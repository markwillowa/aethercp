<?php

namespace Tests\Feature;

use App\Models\Donation;
use App\Models\MarketplaceItem;
use App\Models\MarketplaceListing;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\Marketplace\MarketplaceEscrowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\UsesInMemoryGameDatabase;
use Tests\TestCase;

/**
 * Regression tests for the security review findings: login identity binding, admin promotion,
 * login throttling, PayPal IPN amount checks, and marketplace duplication.
 */
class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;
    use UsesInMemoryGameDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpGameDatabase();
        config(['emulator.password_hash' => 'plain']);
    }

    private function gameAccount(string $userid, string $pass, string $email, int $group = 0): int
    {
        return DB::connection('ragnarok')->table('login')->insertGetId([
            'userid' => $userid, 'user_pass' => $pass, 'email' => $email, 'group_id' => $group,
        ]);
    }

    // ── Login ────────────────────────────────────────────────────────────────

    public function test_web_only_admin_logs_in_with_own_password(): void
    {
        User::factory()->create(['username' => 'owner', 'password' => Hash::make('correct-horse-9'), 'role' => 'admin', 'account_id' => null]);

        $this->post('/login', ['username' => 'owner', 'password' => 'correct-horse-9'])->assertRedirect();
        $this->assertAuthenticated();
        $this->assertSame('admin', auth()->user()->role);
    }

    public function test_wrong_password_is_rejected(): void
    {
        $this->gameAccount('player1', 'secret-one', 'p1@example.test');

        $this->from('/login')->post('/login', ['username' => 'player1', 'password' => 'nope'])
            ->assertRedirect('/login')->assertSessionHasErrors('password');
        $this->assertGuest();
    }

    public function test_vip_game_group_does_not_become_web_admin(): void
    {
        $this->gameAccount('vip_player', 'vip-pass-1', 'vip@example.test', 5);

        $this->post('/login', ['username' => 'vip_player', 'password' => 'vip-pass-1'])->assertRedirect();
        $this->assertSame('user', auth()->user()->role);
    }

    public function test_admin_game_group_becomes_web_admin(): void
    {
        $this->gameAccount('gm_admin', 'gm-pass-99', 'gm@example.test', 99);

        $this->post('/login', ['username' => 'gm_admin', 'password' => 'gm-pass-99'])->assertRedirect();
        $this->assertSame('admin', auth()->user()->role);
    }

    public function test_shared_game_email_must_use_username(): void
    {
        $this->gameAccount('alpha', 'alpha-pass', 'a@a.com');
        $this->gameAccount('beta', 'beta-pass', 'a@a.com');

        $this->from('/login')->post('/login', ['username' => 'a@a.com', 'password' => 'alpha-pass'])
            ->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_web_account_cannot_be_bound_to_another_players_game_account(): void
    {
        // Victim's GM game account; the attacker's unlinked web account uses the same email
        $victimId = $this->gameAccount('victim', 'victim-pass', 'victim@example.test', 99);
        $eve = User::factory()->create([
            'username' => 'eve', 'email' => 'victim@example.test',
            'password' => Hash::make('eve-own-pass'), 'role' => 'user', 'account_id' => null,
        ]);

        // Eve can sign in to her own web account with her own password...
        $this->post('/login', ['username' => 'victim@example.test', 'password' => 'eve-own-pass']);
        $this->assertSame($eve->id, auth()->id());

        // ...but is never linked to the victim's game account, and never inherits its admin rights.
        // (The app may give Eve her own game account; it must be hers, not the victim's.)
        $eve->refresh();
        $this->assertNotEquals($victimId, $eve->account_id);
        if ($eve->account_id) {
            $this->assertSame('eve', DB::connection('ragnarok')->table('login')->where('account_id', $eve->account_id)->value('userid'));
        }
        $this->assertSame('user', $eve->role);
        $this->assertSame(99, (int) DB::connection('ragnarok')->table('login')->where('account_id', $victimId)->value('group_id'));
    }

    public function test_game_password_cannot_be_used_for_a_different_web_account(): void
    {
        $this->gameAccount('victim', 'victim-pass', 'v@example.test');
        User::factory()->create(['username' => 'eve', 'email' => 'v@example.test', 'password' => Hash::make('eve-own-pass'), 'account_id' => null]);

        // Knowing only the victim's game password must not open Eve's (or anyone's) web account by email
        $this->from('/login')->post('/login', ['username' => 'v@example.test', 'password' => 'victim-pass'])
            ->assertSessionHasErrors('password');
        $this->assertGuest();
    }

    public function test_login_is_throttled(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->post('/login', ['username' => 'nobody', 'password' => 'x']);
        }
        $this->post('/login', ['username' => 'nobody', 'password' => 'x'])->assertStatus(429);
    }

    // ── PayPal IPN ──────────────────────────────────────────────────────────

    private function pendingDonation(float $amount = 25.00, string $currency = 'USD'): Donation
    {
        SiteSetting::set('paypal_email', 'billing@example.test');
        SiteSetting::set('paypal_sandbox', 1);
        Http::fake(['https://ipnpb.sandbox.paypal.com/*' => Http::response('VERIFIED', 200)]);

        return Donation::create([
            'account_id' => 2000001, 'amount' => $amount, 'currency' => $currency,
            'points_awarded' => 1000, 'payment_method' => 'paypal', 'status' => 'pending',
            'transaction_reference' => 'INV-' . uniqid(),
        ]);
    }

    private function ipn(Donation $d, array $overrides = []): \Illuminate\Testing\TestResponse
    {
        return $this->post('/donations/paypal/ipn', array_merge([
            'custom' => (string) $d->id, 'txn_id' => 'TXN-' . $d->id, 'payment_status' => 'Completed',
            'mc_gross' => number_format((float) $d->amount, 2, '.', ''), 'mc_currency' => $d->currency,
            'receiver_email' => 'billing@example.test',
        ], $overrides));
    }

    private function cashPoints(int $accountId): int
    {
        return (int) DB::connection('ragnarok')->table('acc_reg_num')
            ->where('account_id', $accountId)->where('key', '#CASHPOINTS')->value('value');
    }

    public function test_ipn_rejects_underpayment(): void
    {
        $d = $this->pendingDonation(100.00);
        $this->ipn($d, ['mc_gross' => '0.01'])->assertStatus(400)->assertSee('AMOUNT_MISMATCH');
        $this->assertSame('pending', $d->fresh()->status);
        $this->assertSame(0, $this->cashPoints(2000001));
    }

    public function test_ipn_rejects_wrong_currency(): void
    {
        $d = $this->pendingDonation(25.00, 'USD');
        $this->ipn($d, ['mc_currency' => 'JPY', 'mc_gross' => '25.00'])->assertStatus(400);
        $this->assertSame('pending', $d->fresh()->status);
    }

    public function test_ipn_requires_configured_receiver(): void
    {
        $d = $this->pendingDonation();
        SiteSetting::set('paypal_email', '');
        $this->ipn($d)->assertStatus(400)->assertSee('RECEIVER_MISMATCH');
        $this->assertSame('pending', $d->fresh()->status);
    }

    public function test_ipn_transaction_cannot_pay_two_donations(): void
    {
        $first = $this->pendingDonation();
        $this->ipn($first, ['txn_id' => 'TXN-SHARED'])->assertOk()->assertSee('OK');

        $second = $this->pendingDonation();
        $this->ipn($second, ['txn_id' => 'TXN-SHARED'])->assertOk()->assertSee('DUPLICATE_TXN');
        $this->assertSame('pending', $second->fresh()->status);
        $this->assertSame(1000, $this->cashPoints(2000001));
    }

    public function test_refunded_donation_is_not_reapproved(): void
    {
        $d = $this->pendingDonation();
        $this->ipn($d)->assertSee('OK');
        $this->ipn($d, ['payment_status' => 'Refunded'])->assertSee('REFUNDED');
        $this->ipn($d)->assertSee('ALREADY_PROCESSED');

        $this->assertSame('refunded', $d->fresh()->status);
        $this->assertSame(1000, $this->cashPoints(2000001), 'points must be credited once only');
    }

    // ── Marketplace ─────────────────────────────────────────────────────────

    private function marketplaceFixture(int $stack, int $listQty): array
    {
        $sellerAcc = $this->gameAccount('seller', 'x', 's@example.test');
        $buyerAcc = $this->gameAccount('buyer', 'x', 'b@example.test');
        $sellerChar = DB::connection('ragnarok')->table('char')->insertGetId(['account_id' => $sellerAcc, 'name' => 'SellerChar', 'zeny' => 0]);
        $buyerChar = DB::connection('ragnarok')->table('char')->insertGetId(['account_id' => $buyerAcc, 'name' => 'BuyerChar', 'zeny' => 1_000_000]);

        $seller = User::factory()->create(['username' => 'seller', 'account_id' => $sellerAcc]);
        $buyer = User::factory()->create(['username' => 'buyer', 'account_id' => $buyerAcc]);

        $item = MarketplaceItem::create([
            'user_id' => $seller->id, 'account_id' => $sellerAcc, 'char_id' => $sellerChar,
            'nameid' => 607, 'item_name' => 'Yggdrasil Berry', 'amount' => $stack, 'identify' => 1,
            'refine' => 0, 'card0' => 0, 'card1' => 0, 'card2' => 0, 'card3' => 0, 'status' => 'in_custody',
        ]);

        $svc = app(MarketplaceEscrowService::class);
        $listing = $svc->createListing($seller, $sellerChar, $item->id, 'zeny', 100, $listQty, 72);

        return compact('svc', 'seller', 'buyer', 'sellerChar', 'buyerChar', 'item', 'listing');
    }

    private function storedAmount(int $accountId): int
    {
        return (int) DB::connection('ragnarok')->table('storage')->where('account_id', $accountId)->where('nameid', 607)->sum('amount');
    }

    public function test_partial_sale_then_cancel_returns_only_the_unsold_items(): void
    {
        ['svc' => $svc, 'seller' => $seller, 'buyer' => $buyer, 'sellerChar' => $sellerChar, 'buyerChar' => $buyerChar, 'item' => $item, 'listing' => $listing]
            = $this->marketplaceFixture(10, 10);

        $svc->purchaseListing($buyer, $buyerChar, $listing->id, 9);
        $svc->cancelListing($seller, $listing->id);
        $svc->withdrawToStorage($seller, $sellerChar, $item->id);

        $this->assertSame(1, $this->storedAmount($seller->account_id), 'only the 1 unsold item may come back');
        $this->assertSame(1_000_000 - 900, (int) DB::connection('ragnarok')->table('char')->where('char_id', $buyerChar)->value('zeny'));
    }

    public function test_selling_out_a_partial_listing_keeps_the_rest_in_custody(): void
    {
        ['svc' => $svc, 'buyer' => $buyer, 'buyerChar' => $buyerChar, 'item' => $item, 'listing' => $listing]
            = $this->marketplaceFixture(10, 4);

        $svc->purchaseListing($buyer, $buyerChar, $listing->id, 4);

        $item->refresh();
        $this->assertSame('in_custody', $item->status);
        $this->assertSame(6, (int) $item->amount);
        $this->assertSame('sold', $listing->fresh()->status);
    }

    public function test_withdraw_twice_delivers_once(): void
    {
        ['svc' => $svc, 'seller' => $seller, 'sellerChar' => $sellerChar, 'item' => $item, 'listing' => $listing]
            = $this->marketplaceFixture(5, 5);
        $svc->cancelListing($seller, $listing->id);

        $svc->withdrawToStorage($seller, $sellerChar, $item->id);
        try {
            $svc->withdrawToStorage($seller, $sellerChar, $item->id);
            $this->fail('second withdrawal should be refused');
        } catch (\RuntimeException) {
        }

        $this->assertSame(5, $this->storedAmount($seller->account_id));
    }

    public function test_purchase_with_insufficient_zeny_changes_nothing(): void
    {
        ['svc' => $svc, 'buyer' => $buyer, 'buyerChar' => $buyerChar, 'listing' => $listing, 'item' => $item]
            = $this->marketplaceFixture(10, 10);
        DB::connection('ragnarok')->table('char')->where('char_id', $buyerChar)->update(['zeny' => 50]);

        try {
            $svc->purchaseListing($buyer, $buyerChar, $listing->id, 1);
            $this->fail('purchase should fail');
        } catch (\RuntimeException) {
        }

        $this->assertSame(10, (int) $listing->fresh()->remaining_quantity, 'reserved stock must be rolled back');
        $this->assertSame(10, (int) $item->fresh()->amount);
        $this->assertSame(50, (int) DB::connection('ragnarok')->table('char')->where('char_id', $buyerChar)->value('zeny'));
    }

    public function test_cash_points_debit_cannot_go_negative(): void
    {
        DB::connection('ragnarok')->table('acc_reg_num')->insert(['account_id' => 42, 'key' => '#CASHPOINTS', 'index' => 0, 'value' => 100]);
        $svc = app(MarketplaceEscrowService::class);

        $this->assertSame(40, $svc->adjustCashPoints(42, -60));
        $this->expectException(\RuntimeException::class);
        $svc->adjustCashPoints(42, -60);
    }
}

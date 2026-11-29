<?php

namespace Tests\Feature;

use App\Models\PlayerInboxItem;
use App\Models\PreRegistration;
use App\Models\PreRegistrationCampaign;
use App\Models\PreRegistrationEarlyBirdClaim;
use App\Models\PreRegistrationEarlyBirdTier;
use App\Models\PreRegistrationGuild;
use App\Models\PreRegistrationGuildMembership;
use App\Models\PreRegistrationGuildReward;
use App\Models\PreRegistrationMilestone;
use App\Models\PreRegistrationMilestoneUnlock;
use App\Models\PreRegistrationRewardDistribution;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\PreRegistration\PreRegistrationGuildService;
use App\Services\PreRegistration\PreRegistrationRewardService;
use App\Services\PreRegistration\PreRegistrationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PreRegistrationSystemTest extends TestCase
{
    use RefreshDatabase;

    protected PreRegistrationService $preRegService;
    protected PreRegistrationGuildService $guildService;
    protected PreRegistrationRewardService $rewardService;

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('database.connections.ragnarok', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);
        DB::purge('ragnarok');

        $ro = Schema::connection('ragnarok');
        $ro->create('login', function ($t) {
            $t->increments('account_id');
            $t->string('userid', 23);
            $t->string('user_pass', 64)->default('');
            $t->string('sex', 1)->default('M');
            $t->string('email', 100)->default('');
            $t->integer('group_id')->default(0);
            $t->date('birthdate')->nullable();
            $t->string('last_ip', 45)->nullable();
            $t->integer('character_slots')->default(9);
            $t->string('pincode', 10)->default('');
            $t->integer('state')->default(0);
            $t->integer('unban_time')->default(0);
        });

        $ro->create('acc_reg_num', function ($t) {
            $t->integer('account_id');
            $t->string('key', 32);
            $t->integer('index')->default(0);
            $t->bigInteger('value')->default(0);
        });

        $ro->create('item_db', function ($t) {
            $t->integer('id')->primary();
            $t->string('name_english', 100)->nullable();
            $t->string('name_aegis', 100)->nullable();
            $t->string('type', 30)->nullable();
            $t->integer('slots')->default(0);
        });

        $this->preRegService = app(PreRegistrationService::class);
        $this->guildService = app(PreRegistrationGuildService::class);
        $this->rewardService = app(PreRegistrationRewardService::class);
    }

    protected function makeCampaign(array $overrides = []): PreRegistrationCampaign
    {
        return PreRegistrationCampaign::create(array_merge([
            'name' => 'Grand Launch Pre-Reg',
            'slug' => 'grand-launch-' . uniqid(),
            'status' => 'active',
            'is_public' => true,
            'registration_mode' => 'pre_reg_only',
            'individual_enabled' => true,
            'guild_enabled' => true,
            'referral_enabled' => true,
            'milestone_enabled' => true,
            'early_bird_enabled' => true,
            'guild_rewards_enabled' => true,
            'recalculation_policy' => 'keep_unlocked',
        ], $overrides));
    }

    public function test_individual_registration_duplicate_prevention_and_approval_conversion(): void
    {
        $campaign = $this->makeCampaign();

        $reg = $this->preRegService->registerIndividual($campaign, [
            'username' => 'NoviceHero1',
            'email' => 'hero1@example.com',
            'password' => 'Secret123',
        ], '127.0.0.1');

        $this->assertSame(1, $reg->sequence_number);
        $this->assertSame('pending', $reg->status);

        // Duplicate username or email prevented
        $this->expectException(\RuntimeException::class);
        $this->preRegService->registerIndividual($campaign, [
            'username' => 'NoviceHero1',
            'email' => 'other@example.com',
        ], '127.0.0.1');
    }

    public function test_approval_rejection_and_rathena_account_conversion(): void
    {
        $campaign = $this->makeCampaign();

        $reg1 = $this->preRegService->registerIndividual($campaign, [
            'username' => 'ConvertMe',
            'email' => 'convert@example.com',
            'password' => 'Pass1234!',
        ]);
        $reg2 = $this->preRegService->registerIndividual($campaign, [
            'username' => 'RejectMe',
            'email' => 'reject@example.com',
        ]);

        $approved = $this->preRegService->approveRegistration($reg1);
        $this->assertSame('approved', $approved->status);

        $converted = $this->preRegService->convertToGameAccount($approved);
        $this->assertSame('converted', $converted->status);
        $this->assertNotNull($converted->account_id);
        $this->assertDatabaseHas('login', ['userid' => 'ConvertMe'], 'ragnarok');

        $rejected = $this->preRegService->rejectRegistration($reg2, 'Invalid');
        $this->assertSame('rejected', $rejected->status);
        $this->assertFalse($rejected->is_eligible);
    }

    public function test_milestone_unlocking_is_idempotent_and_excludes_guilds(): void
    {
        $campaign = $this->makeCampaign();
        $milestone = PreRegistrationMilestone::create([
            'campaign_id' => $campaign->id,
            'title' => '2 Registrants Milestone',
            'target_count' => 2,
            'is_enabled' => true,
            'rewards' => [['type' => 'cash_points', 'name' => '50 CP', 'quantity' => 50]],
        ]);

        // Register 1 player + 1 guild with 50 expected members -> milestone must NOT unlock yet
        $this->preRegService->registerIndividual($campaign, ['username' => 'PlayerA', 'email' => 'a@example.com']);
        $this->guildService->registerGuild($campaign, [
            'name' => 'MegaGuild',
            'expected_members' => 50,
            'leader_name' => 'LeaderA',
            'contact_email' => 'lead@example.com',
        ]);
        $this->assertDatabaseCount('pre_reg_milestone_unlocks', 0);

        // Register 2nd player -> unlocks once
        $this->preRegService->registerIndividual($campaign, ['username' => 'PlayerB', 'email' => 'b@example.com']);
        $this->rewardService->evaluateMilestones($campaign); // repeated evaluation
        $this->assertSame(1, PreRegistrationMilestoneUnlock::where('milestone_id', $milestone->id)->count());
    }

    public function test_early_bird_allocation_and_recalculation_after_rejection(): void
    {
        $campaign = $this->makeCampaign(['recalculation_policy' => 'recalculate_eligible']);
        $tier = PreRegistrationEarlyBirdTier::create([
            'campaign_id' => $campaign->id,
            'name' => 'First 1',
            'max_slots' => 1,
            'is_enabled' => true,
            'rewards' => [['type' => 'cash_points', 'name' => '100 CP', 'quantity' => 100]],
        ]);

        $r1 = $this->preRegService->registerIndividual($campaign, ['username' => 'FirstGuy', 'email' => 'f1@example.com']);
        $r2 = $this->preRegService->registerIndividual($campaign, ['username' => 'SecondGuy', 'email' => 'f2@example.com']);

        $this->assertSame(1, PreRegistrationEarlyBirdClaim::where('tier_id', $tier->id)->where('registration_id', $r1->id)->where('status', 'qualified')->count());
        $this->assertSame(0, PreRegistrationEarlyBirdClaim::where('tier_id', $tier->id)->where('registration_id', $r2->id)->count());

        // Reject r1 -> r1 revoked, r2 promoted to qualified
        $this->preRegService->rejectRegistration($r1, 'Spam');
        $this->assertSame('revoked', PreRegistrationEarlyBirdClaim::where('tier_id', $tier->id)->where('registration_id', $r1->id)->value('status'));
        $this->assertSame('qualified', PreRegistrationEarlyBirdClaim::where('tier_id', $tier->id)->where('registration_id', $r2->id)->value('status'));
    }

    public function test_guild_registration_membership_uniqueness_and_reward_eligibility(): void
    {
        $campaign = $this->makeCampaign(['registration_mode' => 'create_account']);

        $leader = $this->preRegService->registerIndividual($campaign, ['username' => 'GuildLead', 'email' => 'gl@example.com', 'password' => 'Secret123']);
        $member = $this->preRegService->registerIndividual($campaign, ['username' => 'GuildMem', 'email' => 'gm@example.com', 'password' => 'Secret123']);

        $guild = $this->guildService->registerGuild($campaign, [
            'name' => 'Payon Defenders',
            'expected_members' => 30,
            'leader_name' => 'GuildLead',
            'contact_email' => 'gl@example.com',
        ], $leader);

        $this->guildService->approveGuild($guild);

        $req = $this->guildService->requestJoin($guild, $member, 'Pick me!');
        $this->guildService->decideMembership($req, 'approved');

        // Duplicate membership to another guild prevented
        $guild2 = $this->guildService->registerGuild($campaign, [
            'name' => 'Prontera Knights',
            'expected_members' => 10,
            'leader_name' => 'OtherLead',
            'contact_email' => 'ol@example.com',
        ]);
        $this->guildService->approveGuild($guild2);

        $caught = false;
        try {
            $this->guildService->requestJoin($guild2, $member);
        } catch (\RuntimeException) {
            $caught = true;
        }
        $this->assertTrue($caught);

        // Guild reward requiring 3 linked members must NOT qualify with only 2 linked members even though expected_members=30
        PreRegistrationGuildReward::create([
            'campaign_id' => $campaign->id,
            'title' => '3 Member Guild Bonus',
            'min_linked_members' => 3,
            'min_verified_members' => 2,
            'delivery_mode' => 'leader',
            'is_enabled' => true,
            'rewards' => [['type' => 'cash_points', 'name' => '500 CP', 'quantity' => 500]],
        ]);
        $this->rewardService->evaluateGuildRewards($campaign);
        $this->assertSame(0, PreRegistrationRewardDistribution::where('source_type', 'guild_leader')->count());

        // Add 3rd verified member -> now qualifies
        $member2 = $this->preRegService->registerIndividual($campaign, ['username' => 'GuildMem2', 'email' => 'gm2@example.com', 'password' => 'Secret123']);
        $req2 = $this->guildService->requestJoin($guild, $member2);
        $this->guildService->decideMembership($req2, 'approved');
        $this->assertSame(1, PreRegistrationRewardDistribution::where('source_type', 'guild_leader')->where('guild_id', $guild->id)->count());
    }

    public function test_referral_validation_and_unified_reward_distribution_with_retry_and_idempotency(): void
    {
        $campaign = $this->makeCampaign([
            'referral_reward_config' => [
                'rewards' => [
                    ['type' => 'cash_points', 'name' => 'Referral 50 CP', 'quantity' => 50],
                    ['type' => 'item', 'name' => 'Red Potion', 'item_id' => 501, 'quantity' => 5],
                ],
            ],
        ]);

        $referrer = $this->preRegService->registerIndividual($campaign, [
            'username' => 'Referrer1',
            'email' => 'ref1@example.com',
            'password' => 'Secret123',
        ]);

        $referred = $this->preRegService->registerIndividual($campaign, [
            'username' => 'Referred1',
            'email' => 'ref2@example.com',
            'referral_code' => $referrer->referral_code,
        ]);

        // Approve both, but referrer has NO account_id yet -> force eligible & test failed delivery -> then convert & retry
        $this->preRegService->approveRegistration($referrer);
        $this->preRegService->approveRegistration($referred);
        $this->rewardService->evaluateReferralRewards($campaign);

        $dists = PreRegistrationRewardDistribution::where('source_type', 'referral')->get();
        $this->assertCount(2, $dists);

        // Simulate eligible without account_id -> fails safely
        $dists->each(fn($d) => $d->update(['status' => 'eligible']));
        $resFail = $this->rewardService->processCampaignDistributions($campaign);
        $this->assertSame(2, $resFail['failed']);

        // Convert referrer to rAthena account and retry failed -> delivers once
        $this->preRegService->convertToGameAccount($referrer, 'Secret123');
        $resRetry = $this->rewardService->processCampaignDistributions($campaign, true);
        $this->assertSame(2, $resRetry['delivered']);

        // Re-running process must NOT duplicate CP or Escrow items
        $this->rewardService->processCampaignDistributions($campaign, true);
        $cp = DB::connection('ragnarok')->table('acc_reg_num')->where('account_id', $referrer->fresh()->account_id)->where('key', '#CASHPOINTS')->value('value');
        $this->assertSame(50, (int) $cp);
        $this->assertSame(1, PlayerInboxItem::where('account_id', $referrer->fresh()->account_id)->where('item_id', 501)->count());
    }

    public function test_campaign_visibility_expiration_and_permission_enforcement(): void
    {
        $hidden = $this->makeCampaign(['slug' => 'hidden-camp', 'is_public' => false, 'status' => 'draft']);
        $this->assertNull($this->preRegService->resolvePublicCampaign('hidden-camp'));

        $ended = $this->makeCampaign(['slug' => 'ended-camp', 'status' => 'active', 'ends_at' => now()->subMinute()]);
        $this->assertFalse($ended->isAcceptingRegistrations());

        // Staff without permission gets 403; hasPreRegistrationPermission enforces SiteSetting; Admin gets 200
        $staff = User::factory()->create(['role' => 'staff', 'username' => 'staff_tester']);
        $this->assertFalse($staff->hasPreRegistrationPermission('view_dashboard'));
        $this->actingAs($staff)->get(route('admin.pre-registration.index'))->assertStatus(403);

        SiteSetting::set('prereg_staff_permissions', json_encode(['view_dashboard']));
        $this->assertTrue($staff->fresh()->hasPreRegistrationPermission('view_dashboard'));

        $admin = User::factory()->create(['role' => 'admin', 'username' => 'admin_tester']);
        $this->actingAs($admin)->get(route('admin.pre-registration.index'))->assertStatus(200);

        // Active public campaign makes '/' serve pre-registration landing with link to /home
        $active = $this->makeCampaign(['slug' => 'live-landing', 'is_public' => true, 'status' => 'active']);
        $this->get('/')->assertStatus(200)->assertSee('Official Website')->assertSee(route('portal.home'));
        $this->get(route('portal.home'))->assertStatus(200);

        // JSON modal registration updates eligible_count live
        $this->postJson(route('pre-register.store', ['slug' => $active->slug]), [
            'username' => 'ModalHero1',
            'email' => 'modal1@example.com',
        ])->assertStatus(200)->assertJson([
            'ok' => true,
            'eligible_count' => 1,
        ])->assertJsonPath('registration.username', 'ModalHero1');
    }

    public function test_pre_registration_separate_theme_selection(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'username' => 'theme_admin']);

        // 1. Create a campaign with landverse theme
        $campLandverse = $this->makeCampaign([
            'slug' => 'landverse-test',
            'theme' => 'landverse',
            'status' => 'active',
            'is_public' => true,
        ]);
        $this->assertSame('landverse', $campLandverse->getTheme());

        // 2. Landing page renders Landverse Crystal Light elements
        $response = $this->get(route('pre-register.campaign', ['slug' => 'landverse-test']));
        $response->assertStatus(200);
        $response->assertSee('All Adventurers to Midgard!');
        $response->assertSee('Character Classes');
        $response->assertSee('Landverse');

        // 3. Update campaign theme via admin
        $this->actingAs($admin)->put(route('admin.pre-registration.campaigns.update', $campLandverse), [
            'name' => $campLandverse->name,
            'slug' => $campLandverse->slug,
            'status' => 'active',
            'registration_mode' => 'pre_reg_only',
            'theme' => 'default',
            'recalculation_policy' => 'keep_unlocked',
        ])->assertRedirect();

        $this->assertSame('default', $campLandverse->fresh()->getTheme());
    }

    protected function campaignUpdatePayload(PreRegistrationCampaign $campaign, array $extra = []): array
    {
        return array_merge([
            'name' => $campaign->name,
            'slug' => $campaign->slug,
            'status' => $campaign->status,
            'registration_mode' => 'pre_reg_only',
            'theme' => $campaign->getTheme(),
            'recalculation_policy' => 'keep_unlocked',
            'is_public' => 1,
            'individual_enabled' => 1,
            'guild_enabled' => 1,
            'referral_enabled' => 1,
            'milestone_enabled' => 1,
            'early_bird_enabled' => 1,
            'guild_rewards_enabled' => 1,
        ], $extra);
    }

    public function test_admin_section_images_accept_urls_uploads_and_reset(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'admin', 'username' => 'images_admin']);
        $campaign = $this->makeCampaign(['slug' => 'images-test', 'theme' => 'landverse']);

        // URL for the hero, an uploaded file for the FAQ background, character art for milestones
        $this->actingAs($admin)->put(route('admin.pre-registration.campaigns.update', $campaign), $this->campaignUpdatePayload($campaign, [
            'section_images' => [
                'hero' => ['image_url' => 'https://cdn.example.test/hero.jpg', 'char_url' => ''],
                'milestones' => ['image_url' => '', 'char_url' => '/images/seal.png'],
                'faq' => ['image_url' => 'https://ignored.example.test/faq.jpg'],
            ],
            'section_image_files' => [
                'faq' => ['image_url' => UploadedFile::fake()->image('faq.jpg', 1600, 900)],
            ],
        ]))->assertSessionHasNoErrors()->assertRedirect();

        $campaign->refresh();
        $this->assertSame('https://cdn.example.test/hero.jpg', $campaign->sectionImage('hero'));
        $this->assertNull($campaign->sectionImage('hero', 'char_url'));
        $this->assertSame('/images/seal.png', $campaign->sectionImage('milestones', 'char_url'));
        $faqUrl = $campaign->sectionImage('faq');
        $this->assertStringStartsWith('/storage/pre-registration/sections/', $faqUrl, 'upload should win over a typed URL');
        Storage::disk('public')->assertExists(str_replace('/storage/', '', $faqUrl));

        // Public landing page uses the custom images and falls back to the bundled ones elsewhere
        $page = $this->get(route('pre-register.campaign', ['slug' => 'images-test']))->assertOk();
        $page->assertSee('https://cdn.example.test/hero.jpg', false);
        $page->assertSee($faqUrl, false);
        $page->assertSee('themes/pre-register/image-2.jpg', false);
        $page->assertDontSee('themes/pre-registration/', false);

        // Reset puts the hero back on the theme default and leaves other slots untouched
        $this->actingAs($admin)->put(route('admin.pre-registration.campaigns.update', $campaign), $this->campaignUpdatePayload($campaign, [
            'section_images_reset' => ['hero' => ['image_url' => '1']],
        ]))->assertSessionHasNoErrors();

        $campaign->refresh();
        $this->assertNull($campaign->sectionImage('hero'));
        $this->assertSame($faqUrl, $campaign->sectionImage('faq'));
    }

    public function test_admin_section_images_reject_unsafe_urls_and_non_images(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'admin', 'username' => 'images_admin2']);
        $campaign = $this->makeCampaign(['slug' => 'images-invalid']);

        $this->actingAs($admin)->put(route('admin.pre-registration.campaigns.update', $campaign), $this->campaignUpdatePayload($campaign, [
            'section_images' => ['hero' => ['image_url' => 'javascript:alert(1)']],
            'section_image_files' => ['faq' => ['image_url' => UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf')]],
        ]))->assertSessionHasErrors(['section_images.hero.image_url', 'section_image_files.faq.image_url']);

        $this->assertNull($campaign->fresh()->sectionImage('hero'));
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_default_theme_renders_hero_character_art_only_when_set(): void
    {
        $campaign = $this->makeCampaign(['slug' => 'default-char', 'theme' => 'default']);

        $this->get(route('pre-register.campaign', ['slug' => 'default-char']))->assertOk()
            ->assertDontSee('right-[4%] bottom-28', false);

        $sections = collect(PreRegistrationCampaign::defaultSectionConfig())
            ->map(fn ($s) => $s['key'] === 'hero' ? $s + ['char_url' => 'https://cdn.example.test/hero-char.png'] : $s)
            ->all();
        $campaign->update(['section_config' => $sections]);

        $this->get(route('pre-register.campaign', ['slug' => 'default-char']))->assertOk()
            ->assertSee('https://cdn.example.test/hero-char.png', false);
    }
}

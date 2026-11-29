<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\UsesInMemoryGameDatabase;

/**
 * Login with accounts created by the test itself. The panel no longer ships hardcoded
 * admin accounts, so nothing here depends on seeded credentials.
 */
class LoginAuthenticationTest extends TestCase
{
    use RefreshDatabase;
    use UsesInMemoryGameDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpGameDatabase();
        config(['emulator.password_hash' => 'plain']);
    }

    public function test_login_with_installer_created_admin_credentials(): void
    {
        User::factory()->create([
            'username' => 'site_admin',
            'password' => Hash::make('Installer-Chosen-1'),
            'role' => 'admin',
            'account_id' => null,
        ]);

        $response = $this->post('/login', [
            'username' => 'site_admin',
            'password' => 'Installer-Chosen-1',
        ]);

        $response->assertRedirect('/account/profile');
        $this->assertAuthenticated();
    }

    public function test_login_with_game_admin_credentials(): void
    {
        DB::connection('ragnarok')->table('login')->insert([
            'userid' => 'server_owner',
            'user_pass' => 'Owner-Game-Pass-1',
            'email' => 'owner@example.test',
            'group_id' => 99,
        ]);

        $response = $this->post('/login', [
            'username' => 'server_owner',
            'password' => 'Owner-Game-Pass-1',
        ]);

        $response->assertRedirect('/account/profile');
        $this->assertAuthenticated();
        $this->assertSame('admin', auth()->user()->role);
    }

    public function test_login_fails_with_wrong_password(): void
    {
        User::factory()->create([
            'username' => 'site_admin',
            'password' => Hash::make('Installer-Chosen-1'),
            'role' => 'admin',
            'account_id' => null,
        ]);

        $response = $this->from('/login')->post('/login', [
            'username' => 'site_admin',
            'password' => 'not-the-password',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors(['password']);
        $this->assertGuest();
    }
}

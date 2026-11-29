<?php

namespace Tests\Feature;

use App\Models\SiteSetting;
use App\Models\User;
use App\Services\Install\InstallationManager;
use Database\Seeders\AetherDatabaseSeeder;
use Dotenv\Dotenv;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\UsesInMemoryGameDatabase;
use Tests\TestCase;

class InstallationHardeningTest extends TestCase
{
    use RefreshDatabase;
    use UsesInMemoryGameDatabase;

    private string $tmp;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpGameDatabase();

        // Never touch the real storage/installed lock file
        $this->tmp = sys_get_temp_dir() . '/aethercp-install-test-' . uniqid();
        File::ensureDirectoryExists($this->tmp . '/framework/views');
        $this->app->useStoragePath($this->tmp);
        $this->app->forgetScopedInstances();
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->tmp);
        parent::tearDown();
    }

    private function manager(): InstallationManager
    {
        return new InstallationManager();
    }

    public function test_env_writer_round_trips_awkward_passwords(): void
    {
        $env = $this->tmp . '/.env';
        File::put($env, "APP_NAME=Old\nDB_PASSWORD=old\nDB_PASSWORD=duplicate\n");

        $values = [
            'APP_NAME' => 'Aether "Prime" RO',
            'DB_PASSWORD' => 'p$1\\w"d#x \'q',
            'RO_DB_PASSWORD' => '${HOME}$2',
            'NEW_KEY' => 'plain-value',
        ];
        $this->manager()->writeEnv($env, $values);

        $parsed = Dotenv::parse(File::get($env));
        foreach ($values as $key => $value) {
            $this->assertSame($value, $parsed[$key], "{$key} must survive .env round-trip");
        }
        $this->assertSame(1, preg_match_all('/^DB_PASSWORD=/m', File::get($env)), 'duplicate keys are collapsed');
    }

    public function test_env_writer_rejects_line_breaks(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->manager()->writeEnv($this->tmp . '/.env', ['APP_NAME' => "x\nAPP_DEBUG=true"]);
    }

    public function test_seed_module_filter_never_allows_admin(): void
    {
        $this->assertSame(['settings', 'news'], $this->manager()->filterSeedModules(['admin', 'settings', 'NEWS', 'users']));
        $this->assertSame([], $this->manager()->filterSeedModules('admin'));
    }

    public function test_seeder_creates_no_admin_without_configuration(): void
    {
        config(['aether.initial_admin' => ['username' => null, 'email' => null, 'password' => null]]);
        (new AetherDatabaseSeeder())->run();

        $this->assertSame(0, User::where('role', 'admin')->count());
        $this->assertSame(0, User::count(), 'no hardcoded accounts are seeded');
    }

    public function test_seeder_creates_configured_admin_only(): void
    {
        config(['aether.initial_admin' => ['username' => 'owner', 'email' => 'owner@example.test', 'password' => 'long-enough-1']]);
        (new AetherDatabaseSeeder())->run(['admin']);

        $this->assertSame(['owner'], User::where('role', 'admin')->pluck('username')->all());
    }

    public function test_empty_seeder_selection_seeds_nothing(): void
    {
        (new AetherDatabaseSeeder())->run([]);

        $this->assertSame(0, User::count());
        $this->assertSame(0, SiteSetting::count());
    }

    public function test_create_admin_refuses_takeover_and_short_passwords(): void
    {
        $m = $this->manager();

        try {
            $m->createAdmin('owner', 'owner@example.test', 'short');
            $this->fail('short password accepted');
        } catch (ValidationException) {
        }

        User::factory()->create(['username' => 'existing', 'role' => 'user']);
        try {
            $m->createAdmin('existing', 'x@example.test', 'long-enough-1');
            $this->fail('existing username taken over');
        } catch (ValidationException) {
        }

        $m->createAdmin('owner', 'owner@example.test', 'long-enough-1');
        try {
            $m->createAdmin('second', 'second@example.test', 'long-enough-2');
            $this->fail('second admin created by installer');
        } catch (ValidationException) {
        }

        $this->assertSame(['owner'], User::where('role', 'admin')->pluck('username')->all());
    }

    public function test_database_flag_keeps_installer_closed_when_lock_file_is_lost(): void
    {
        SiteSetting::set('installed', 'true');
        $this->assertFileDoesNotExist(storage_path('installed'));

        $this->assertTrue($this->manager()->isInstalled());
        $this->assertFileExists(storage_path('installed'), 'lock file is restored');
    }

    public function test_installer_endpoints_refuse_after_install(): void
    {
        $this->manager()->markInstalled('owner');

        $this->postJson('/install/setup-admin', [
            'admin_type' => 'create_new_account', 'username' => 'evil', 'email' => 'e@example.test', 'password' => 'long-enough-1',
        ])->assertStatus(403);
        $this->postJson('/install/setup-environment', [])->assertStatus(403);

        $this->assertFalse(User::where('username', 'evil')->exists());
    }
}

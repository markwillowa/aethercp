<?php

namespace App\Console\Commands;

use App\Services\Install\InstallationManager;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AetherInstallCommand extends Command
{
    protected $signature = 'aether:install
        {--admin-username= : Username for the first administrator}
        {--admin-email= : Email for the first administrator}
        {--admin-password= : Password for the first administrator (prompted securely if omitted)}
        {--seed=* : Starter content to seed: settings, badges, attendance, donations, news, downloads (default: all)}
        {--no-seed : Do not seed any starter content}
        {--force : Run without confirmation prompts}';

    protected $description = 'Install AetherCP: migrate the web database, seed starter content, create the first administrator and close the web installer';

    public function handle(InstallationManager $installation): int
    {
        $this->info('==========================================');
        $this->info('      AETHERCP - INSTALLATION');
        $this->info('==========================================');

        if ($installation->isInstalled()) {
            $this->error('AetherCP is already installed. Nothing was changed.');
            return self::FAILURE;
        }

        // 1. Web database
        $this->line('1. Checking the AetherCP web database connection...');
        try {
            DB::connection()->getPdo();
            $this->info('   [OK] Web database connected.');
        } catch (\Throwable $e) {
            $this->error('   [FAILED] Could not connect to the web database: ' . $e->getMessage());
            $this->line('   Check DB_* in your .env file.');
            return self::FAILURE;
        }

        // 2. Game database (optional at this point; the panel needs it at runtime)
        $this->line('2. Checking the Ragnarok game database connection...');
        try {
            DB::connection('ragnarok')->getPdo();
            $this->info('   [OK] Game database connected.');
        } catch (\Throwable $e) {
            $this->warn('   [WARNING] Game database not reachable: ' . $e->getMessage());
            $this->line('   Check RO_DB_* in your .env file. Login and game pages need it.');
        }

        // 3. Application key
        $installation->ensureAppKey(base_path('.env'));

        // 4. Migrations
        $this->line('3. Running database migrations...');
        Artisan::call('migrate', ['--force' => true], $this->output);

        // 5. Starter content (never an admin account)
        $modules = $this->option('no-seed')
            ? []
            : ($this->option('seed') ? $installation->filterSeedModules($this->option('seed')) : InstallationManager::SEEDABLE_MODULES);
        if ($modules) {
            $this->line('4. Seeding starter content: ' . implode(', ', $modules) . '...');
            (new \Database\Seeders\AetherDatabaseSeeder())->setCommand($this)->run($modules);
        } else {
            $this->line('4. Skipping starter content.');
        }

        // 6. First administrator
        $this->line('5. Creating the first administrator...');
        $username = $this->option('admin-username') ?: $this->ask('Admin username');
        $email = $this->option('admin-email') ?: $this->ask('Admin email');
        $password = $this->option('admin-password');
        if (!$password) {
            $password = $this->secret('Admin password (min ' . InstallationManager::MIN_ADMIN_PASSWORD . ' characters)');
            if ($password !== $this->secret('Confirm admin password')) {
                $this->error('   Passwords do not match. Nothing was created; run the command again.');
                return self::FAILURE;
            }
        }
        if (!$username || !$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('   A username and a valid email are required.');
            return self::FAILURE;
        }

        try {
            $admin = $installation->createAdmin((string) $username, (string) $email, (string) $password);
        } catch (ValidationException $e) {
            $this->error('   ' . collect($e->errors())->flatten()->first());
            return self::FAILURE;
        }

        // 7. Public storage link for uploads, then close the installer
        if ($warning = $installation->linkStorage()) {
            $this->warn('   ' . $warning);
        }
        $installation->markInstalled($admin->username);

        $this->newLine();
        $this->info('AetherCP installed. The web installer is now closed.');
        $this->line("Sign in as '{$admin->username}' at " . rtrim((string) config('app.url'), '/') . '/login');

        return self::SUCCESS;
    }
}

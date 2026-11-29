<?php

namespace App\Services\Install;

use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

/**
 * Single source of truth for installation state, shared by the web installer,
 * `php artisan aether:install` and the EnsureInstalled middleware.
 */
class InstallationManager
{
    /** Starter-content modules an installer may request. The admin account is never seeded. */
    public const SEEDABLE_MODULES = ['settings', 'badges', 'attendance', 'donations', 'news', 'downloads'];

    public const MIN_ADMIN_PASSWORD = 8;

    private ?bool $installedCache = null;

    public function lockPath(): string
    {
        return storage_path('installed');
    }

    /**
     * Installed if the lock file exists, or the database says so. The database check means a
     * redeploy that loses storage/installed does not reopen the unauthenticated installer;
     * the lock file is recreated instead.
     */
    public function isInstalled(): bool
    {
        if ($this->installedCache !== null) {
            return $this->installedCache;
        }

        if (File::exists($this->lockPath())) {
            return $this->installedCache = true;
        }

        try {
            if (Schema::hasTable('site_settings') && SiteSetting::get('installed') === 'true') {
                $this->writeLockFile(['restored_at' => now()->toIso8601String(), 'reason' => 'lock file was missing; database reports installed']);
                return $this->installedCache = true;
            }
        } catch (\Throwable) {
            // Database not configured yet: genuinely not installed.
        }

        return $this->installedCache = false;
    }

    public function markInstalled(string $adminUsername): void
    {
        $this->writeLockFile([
            'installed_at' => now()->toIso8601String(),
            'version' => config('aether.version', '1.0.0'),
            'admin_account' => $adminUsername,
        ]);
        SiteSetting::set('installed', 'true');
        $this->installedCache = true;
    }

    private function writeLockFile(array $data): void
    {
        try {
            File::put($this->lockPath(), json_encode($data, JSON_PRETTY_PRINT));
        } catch (\Throwable) {
            // Read-only storage: the database flag still protects the installer.
        }
    }

    /**
     * @param  mixed  $requested  value from the request / CLI
     * @return array<int, string> only known starter-content modules
     */
    public function filterSeedModules(mixed $requested): array
    {
        if (!is_array($requested)) {
            return [];
        }

        return array_values(array_intersect(self::SEEDABLE_MODULES, array_map(fn ($m) => strtolower(trim((string) $m)), $requested)));
    }

    /**
     * Create the first administrator. Refuses if an admin already exists or the username is taken,
     * so the installer can never be used to take over an existing account.
     */
    public function createAdmin(string $username, string $email, string $password): User
    {
        $username = trim($username);
        $email = trim($email);

        if (User::where('role', 'admin')->exists()) {
            throw ValidationException::withMessages(['username' => 'An administrator already exists. Sign in with that account instead.']);
        }
        if (User::where('username', $username)->exists()) {
            throw ValidationException::withMessages(['username' => "The username '{$username}' is already taken."]);
        }
        if (strlen($password) < self::MIN_ADMIN_PASSWORD) {
            throw ValidationException::withMessages(['password' => 'The administrator password must be at least ' . self::MIN_ADMIN_PASSWORD . ' characters.']);
        }

        $user = User::create([
            'username' => $username,
            'name' => $username,
            'email' => $email,
            'password' => Hash::make($password),
            'role' => 'admin',
            'is_active' => true,
        ]);
        $user->plain_password = $password;
        $user->syncToRagnarokLogin();

        return $user;
    }

    /** Make uploaded files (public disk) reachable at /storage. Not fatal on hosts that forbid symlinks. */
    public function linkStorage(): ?string
    {
        if (File::exists(public_path('storage'))) {
            return null;
        }
        try {
            Artisan::call('storage:link');
            return null;
        } catch (\Throwable $e) {
            return 'Could not create the public/storage link (' . $e->getMessage() . '). Uploaded images will not display until you run "php artisan storage:link" or create the link in your hosting panel.';
        }
    }

    /** Ensure APP_KEY is set in .env; generate and persist one if it is missing. */
    public function ensureAppKey(string $envPath): ?string
    {
        if (!File::exists($envPath)) {
            return null;
        }
        $content = File::get($envPath);
        if (preg_match('/^APP_KEY=("?)base64:[A-Za-z0-9+\/=]{40,}\1\s*$/m', $content)) {
            return null;
        }
        $key = 'base64:' . base64_encode(random_bytes(32));
        $this->writeEnv($envPath, ['APP_KEY' => $key]);
        config(['app.key' => $key]);

        return $key;
    }

    /**
     * Set KEY=value pairs in a .env file. Values are quoted and escaped so passwords containing
     * $, ", \, # or spaces survive intact; newlines are rejected outright.
     *
     * @param  array<string, scalar|null>  $values
     */
    public function writeEnv(string $path, array $values): void
    {
        $content = File::exists($path) ? str_replace("\r\n", "\n", File::get($path)) : '';

        foreach ($values as $key => $value) {
            if (!preg_match('/^[A-Z][A-Z0-9_]*$/', $key)) {
                throw new \InvalidArgumentException("Invalid .env key: {$key}");
            }
            $line = $key . '=' . self::formatEnvValue($value);
            $pattern = '/^' . preg_quote($key, '/') . '=.*$/m';
            if (preg_match($pattern, $content)) {
                // Callback replacement: the value is inserted literally ($1, \\ etc. are not interpreted)
                $content = preg_replace_callback($pattern, fn () => $line, $content, 1);
                // Drop any later duplicate definitions of the same key
                $first = true;
                $content = preg_replace_callback($pattern, function ($m) use (&$first) {
                    if ($first) {
                        $first = false;
                        return $m[0];
                    }
                    return "\0REMOVE\0";
                }, $content);
                $content = preg_replace("/^\0REMOVE\0\n?/m", '', $content);
            } else {
                $content = rtrim($content, "\n") . "\n" . $line . "\n";
            }
        }

        File::put($path, $content);
    }

    public static function formatEnvValue(mixed $value): string
    {
        if ($value === null) {
            return '';
        }
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }
        $value = (string) $value;
        if (preg_match('/[\r\n\0]/', $value)) {
            throw new \InvalidArgumentException('.env values cannot contain line breaks.');
        }
        if ($value === '' || preg_match('/^[A-Za-z0-9_.:\/@+,=-]+$/', $value)) {
            return $value;
        }

        return '"' . str_replace(['\\', '"', '$'], ['\\\\', '\\"', '\\$'], $value) . '"';
    }
}

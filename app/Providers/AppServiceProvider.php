<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Services\Install\InstallationManager;
use App\Services\Theme\ThemeManager;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Fresh upload / fresh install: create .env from .env.example and make sure it has a real,
        // unique APP_KEY (generated here and saved, never a shared default).
        $envPath = base_path('.env');
        if (!file_exists($envPath)) {
            $examplePath = base_path('.env.example');
            if (file_exists($examplePath)) {
                @copy($examplePath, $envPath);
            } else {
                @file_put_contents($envPath, "APP_NAME=\"AetherCP\"\nAPP_ENV=production\nAPP_DEBUG=false\nSESSION_DRIVER=file\nCACHE_STORE=file\n");
            }
        }
        if (empty(config('app.key')) && is_writable($envPath)) {
            try {
                (new InstallationManager())->ensureAppKey($envPath);
            } catch (\Throwable $e) {
                // Falls through to the installer-only temporary key in boot()
            }
        }

        // When not installed, force session and cache to file so unmigrated database doesn't crash on sessions table
        if (!file_exists(storage_path('installed'))) {
            config([
                'session.driver' => 'file',
                'cache.default' => 'file',
            ]);
        }

        $this->app->scoped(InstallationManager::class);

        $this->app->singleton(ThemeManager::class, function () {
            return new ThemeManager();
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(ThemeManager $themeManager): void
    {
        // .env could not be written (read-only upload): let the installer page run on a temporary,
        // per-process random key. Once installed, a missing APP_KEY is a hard error rather than a shared default.
        if (empty(config('app.key')) && !file_exists(storage_path('installed'))) {
            config(['app.key' => 'base64:' . base64_encode(random_bytes(32))]);
        }

        // Dynamically synchronize runtime configuration from database site_settings
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('site_settings')) {
                $dbSettings = \App\Models\SiteSetting::all()->pluck('value', 'key');
                if (!empty($dbSettings['server_name'])) {
                    config(['aether.server_name' => $dbSettings['server_name']]);
                }
                if (!empty($dbSettings['tagline'])) {
                    config(['aether.tagline' => $dbSettings['tagline']]);
                }
                if (!empty($dbSettings['base_rate'])) {
                    config(['aether.rates.base' => $dbSettings['base_rate']]);
                }
                if (!empty($dbSettings['job_rate'])) {
                    config(['aether.rates.job' => $dbSettings['job_rate']]);
                }
                if (!empty($dbSettings['drop_rate'])) {
                    config(['aether.rates.drop' => $dbSettings['drop_rate']]);
                }
                if (!empty($dbSettings['max_base_level'])) {
                    config(['aether.rates.max_base_level' => $dbSettings['max_base_level']]);
                }
                if (!empty($dbSettings['max_job_level'])) {
                    config(['aether.rates.max_job_level' => $dbSettings['max_job_level']]);
                }
                if (isset($dbSettings['discord_url'])) {
                    config(['aether.community.discord' => $dbSettings['discord_url']]);
                }
                if (isset($dbSettings['facebook_url'])) {
                    config(['aether.community.facebook' => $dbSettings['facebook_url']]);
                }
                if (isset($dbSettings['youtube_url'])) {
                    config(['aether.community.youtube' => $dbSettings['youtube_url']]);
                }
                if (isset($dbSettings['twitter_url'])) {
                    config(['aether.community.twitter' => $dbSettings['twitter_url']]);
                }
            }
        } catch (\Throwable $e) {
            // Graceful fallback during migration or installation
        }

        $themeManager->boot();
    }
}

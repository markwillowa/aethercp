<?php

namespace App\Http\Middleware;

use App\Services\Install\InstallationManager;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureInstalled
{
    public function __construct(
        protected InstallationManager $installation
    ) {}

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Allow static assets, build files, theme assets, and up checks without gating
        if ($request->is('themes/*/assets/*', 'build/*', 'up')) {
            return $next($request);
        }

        $isInstalled = $this->installation->isInstalled();

        // In testing environment, allow test suite to run unless explicitly testing the installer
        if (app()->environment('testing') && !$isInstalled) {
            if (!$request->is('install*')) {
                return $next($request);
            }
        }

        // If not installed, redirect all non-installer requests to the installer wizard
        if (!$isInstalled) {
            if (!$request->is('install*')) {
                return redirect()->route('install.index');
            }
            return $next($request);
        }

        // If already installed (lock file or database flag), the installer is closed
        if ($request->is('install*')) {
            if ($request->expectsJson() || !$request->isMethod('get')) {
                return response()->json(['success' => false, 'message' => 'AetherCP is already installed.'], 403);
            }
            return redirect()->route('home')->with('error', 'AetherCP is already installed.');
        }

        return $next($request);
    }
}

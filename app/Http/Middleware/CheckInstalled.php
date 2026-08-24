<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class CheckInstalled
{
    public function handle(Request $request, Closure $next)
    {
        \Log::info('[CHECK INSTALLED] Middleware triggered', [
            'path' => $request->path(),
            'is_setup_route' => $request->is('setup*'),
            'installed_file_exists' => file_exists(storage_path('installed')),
        ]);

        $isSetupRoute = $request->is('setup*');

        // Kalau sudah di route setup → langsung lanjut, skip semua cek
        if ($isSetupRoute) {
            \Log::info('[CHECK INSTALLED] Setup route, skip check');
            return $next($request);
        }

        // Cek apakah sudah pernah di-install
        $isInstalled = file_exists(storage_path('installed'));

        if (!$isInstalled) {
            \Log::warning('[CHECK INSTALLED] Not installed, redirect to /setup');
            return redirect('/setup');
        }

        // Cek apakah DB bisa diakses (tanpa query, hanya ping)
        try {
            \DB::connection()->getPdo();
            \Log::info('[CHECK INSTALLED] DB connection OK');
        } catch (\Throwable $e) {
            \Log::error('[CHECK INSTALLED] DB connection failed', ['error' => $e->getMessage()]);
            // DB tidak bisa diakses → redirect ke setup
            return redirect('/setup');
        }

        \Log::info('[CHECK INSTALLED] All checks passed, continue');
        return $next($request);
    }
}

<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\Request;
return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
        Route::middleware([])
            ->group(base_path('routes/setup.php'));
        }
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*',
        headers: Request::HEADER_X_FORWARDED_FOR |
                 Request::HEADER_X_FORWARDED_HOST |
                 Request::HEADER_X_FORWARDED_PORT |
                 Request::HEADER_X_FORWARDED_PROTO |
                 Request::HEADER_X_FORWARDED_AWS_ELB);

        // Scanner device endpoints tidak pakai session/CSRF (auth via Sanctum
        // bearer token + scanner.api middleware)
        $middleware->preventRequestForgery(['scanner/*']);

        $middleware->prepend(\App\Http\Middleware\CheckInstalled::class);
        $middleware->appendToGroup('web', \App\Http\Middleware\Localization::class);

        // Exclude /setup dari web middleware group
//        $middleware->excludeFromUrlPaths([
//            'setup',
//            'setup/*',
//        ]);



        $middleware->alias([
            'admin.web' => \App\Http\Middleware\AdminMiddleware::class,
            'admin.api' => \App\Http\Middleware\EnsureAdminApi::class,
            'scanner.api' => \App\Http\Middleware\EnsureScannerApi::class,
            'user.role' => \App\Http\Middleware\UserRoleMiddleware::class,
            'localize' => \App\Http\Middleware\Localization::class,
        ]);
    })->withSchedule(function (Schedule $schedule) {
        // Jalankan pengecekan expired booking setiap 1 menit
        $schedule->command('bookings:expire')
                 ->everyMinute()
                 ->withoutOverlapping()
                 ->runInBackground()
                 ->appendOutputTo(storage_path('logs/bookings-expire.log'));

        // Expire wallet topup yang pending > 24 jam
        $schedule->call(function () {
            \App\Modules\Payment\Models\WalletTransaction::where('status', 'pending')
                ->where('type', 'topup')
                ->where('created_at', '<', now()->subHours(24))
                ->update(['status' => 'expired']);
        })->hourly();

        // Cleanup OAuth: hapus token yang di-revoke/expired > 30 hari + code expired > 24 jam.
        // Known-limitation: bergantung pada scheduler jalan (cron). Di Termux, kalau app di-kill
        // oleh sistem, schedule tidak jalan → token mati menumpuk (sampah data, TIDAK berbahaya
        // secara keamanan — token sudah invalid). Di server dengan cron asli otomatis jalan.
        $schedule->call(function () {
            \Illuminate\Support\Facades\DB::table('personal_access_tokens')
                ->where(function ($q) {
                    $q->whereNotNull('revoked_at')->where('revoked_at', '<', now()->subDays(30))
                      ->orWhere(function ($q2) {
                          $q2->whereNull('revoked_at')->where('expires_at', '<', now()->subDays(30));
                      });
                })
                ->delete();

            \Illuminate\Support\Facades\DB::table('oauth_codes')
                ->where('expires_at', '<', now()->subHours(24))
                ->delete();
        })->daily()->at('03:30');
    })->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (\Throwable $e, \Illuminate\Http\Request $request) {

            $dbErrors = [
                'No database selected',
                'Invalid catalog name',
                'Unknown database',
                'Base table or view not found',
                "Can't connect to MySQL",
                'Connection refused',
                'SQLSTATE',
            ];

            $isDbError = collect($dbErrors)
                ->contains(fn($keyword) => str_contains($e->getMessage(), $keyword));

            if ($isDbError && !$request->is('setup*')) {
                return redirect('/setup');
            }

            if ($request->expectsJson()) {
                // Preserve HTTP exception status code (401, 403, 404, dll)
                // bukan hardcode 500 untuk semua error
                if ($e instanceof \Illuminate\Auth\AuthenticationException) {
                    $status = 401;
                } elseif (method_exists($e, 'getStatusCode')) {
                    $status = $e->getStatusCode();
                } else {
                    $status = 500;
                }

                return response()->json([
                    'success' => false,
                    'message' => app()->environment('production') && $status === 500
                        ? 'Terjadi kesalahan pada server.'
                        : $e->getMessage(),
                ], $status);
            }
        });

        $exceptions->report(function (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error($e->getMessage());
        });
    })->create();

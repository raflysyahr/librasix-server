<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Str;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use App\Modules\Loan\Models\LoanRequest;
use App\Modules\Loan\Models\BookLoan;
use App\Modules\Loan\Models\Booking;

class AppServiceProvider extends ServiceProvider
{
    public function register()
    {
        //
    }

    public function boot()
    {

        // ─── OAuth Refresh Rate Limit (kombinasi IP + family) ───
        // Per-IP: 20/min → cegah brute force dari satu sumber.
        // Per-family: 5/min → brute force satu akun tetap ke-throttle walau IP ganti-ganti.
        // Family diekstrak dari refresh_token (di-cache 60s, bukan query tiap request).
        RateLimiter::for('oauth-refresh', function (Request $request) {
            $familyId = null;
            $refreshToken = $request->input('refresh_token');

            if ($refreshToken) {
                $cacheKey = 'oauth_rf:' . hash('sha256', $refreshToken);
                $familyId = \Illuminate\Support\Facades\Cache::remember($cacheKey, 60, function () use ($refreshToken) {
                    return \Illuminate\Support\Facades\DB::table('personal_access_tokens')
                        ->where('refresh_token_hash', hash('sha256', $refreshToken))
                        ->value('oauth_family_id');
                });
            }

            $limits = [Limit::perMinute(20)->by($request->ip())];

            if ($familyId) {
                $limits[] = Limit::perMinute(5)->by('rf:' . $familyId);
            }

            return $limits;
        });

        // ─── Scanner QR Verify Rate Limit ───
        // 60/menit per IP — cukup untuk gerbang perpustakaan ramai
        // (1 scan per detik), tapi tetap mencegah brute-force/DoS.
        RateLimiter::for('scanner-verify', function (Request $request) {
            return Limit::perMinute(60)->by($request->ip());
        });

        View::composer('layouts.admin', function ($view) {
            $view->with([
                'pendingCount'     => LoanRequest::where('status', 'pending')->count(),
                'activeLoansCount' => BookLoan::whereIn('status', ['active', 'overdue'])->count(),
                'bookingCount'     => Booking::whereIn('status', ['waiting', 'active'])->count(),
                // Catatan: booking 'pending' tidak ada di model — disesuaikan
                // dengan query yang sudah ada di AdminController::dashboard()
                // yaitu 'waiting' + 'active'. Sesuaikan jika berbeda.
            ]);
        });



        Paginator::defaultView('vendor.pagination.tailwind');
        Paginator::defaultSimpleView('vendor.pagination.simple-tailwind');

        Blade::component(\App\View\Components\Inputs\Wrapper::class, 'inputs.wrapper');
        Blade::component(\App\View\Components\Inputs\Label::class, 'inputs.label');
        Blade::component(\App\View\Components\Inputs\Text::class, 'inputs.text');
        Blade::component(\App\View\Components\Inputs\Select::class, 'inputs.select');
        Blade::component(\App\View\Components\Inputs\Textarea::class, 'inputs.textarea');

        if (!app()->environment('testing')) {
            View::composer('*', function ($view) {
                if (auth()->check()) {
                    $pendingRequests = \App\Modules\Loan\Models\LoanRequest::where('status', 'pending')->count();
                    $overdueCount = \App\Modules\Loan\Models\BookLoan::where('status', 'overdue')->count();
                    $view->with([
                        'globalPendingRequests' => $pendingRequests,
                        'globalOverdueCount'    => $overdueCount,
                    ]);
                }
            });
        }
    }
}

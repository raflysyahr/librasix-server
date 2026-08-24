<?php

use App\Modules\Loan\Controllers\Api\AdminLoanController;
use App\Modules\Payment\Controllers\PaymentController;
use App\Modules\User\Controllers\Api\AdminUserController;
use App\Modules\User\Controllers\Auth\OAuthTokenController;
use Illuminate\Support\Facades\Route;

// ─── Midtrans Notification (API endpoint, no CSRF) ───
// Midtrans Sandbox dashboard terkonfigurasi mengirim callback ke
// https://domain/api/midtrans/notification — route ini menangani itu.
// Route web (/midtrans/notification) juga tetap ada sebagai alternatif.
Route::post('/midtrans/notification', [PaymentController::class, 'notification']);

// ─── OAuth Token Exchange (Mobile Login via Web, PKCE) ───
// Tukar authorization code + code_verifier → access_token + refresh_token.
Route::post('/oauth/token', [OAuthTokenController::class, 'token'])->middleware('throttle:20,1');

// ─── OAuth Refresh (silent re-auth, rotating refresh token) ───
Route::post('/oauth/refresh', [OAuthTokenController::class, 'refresh'])->middleware('throttle:oauth-refresh');

// ─── Admin API (protected: Sanctum token + admin role + admin:* ability) ───
// Token harus punya ability 'admin:*' (least-privilege) — token dengan ability
// '*' tidak akan lolos admin.api middleware (harus token admin yang di-assign).
Route::middleware(['auth:sanctum', 'admin.api', 'throttle:30,1'])->prefix('admin')->group(function () {
    // Loans
    Route::get('/loans', [AdminLoanController::class, 'index'])->name('api.admin.loans.index');
    Route::get('/loans/{loan}', [AdminLoanController::class, 'show'])->name('api.admin.loans.show');

    // Users
    Route::get('/users', [AdminUserController::class, 'index'])->name('api.admin.users.index');
    Route::get('/users/{user}', [AdminUserController::class, 'show'])->name('api.admin.users.show');
    Route::post('/users/{user}/revoke-devices', [AdminUserController::class, 'revokeDevices'])->name('api.admin.users.revoke-devices');
});

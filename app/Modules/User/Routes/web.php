<?php

use Illuminate\Support\Facades\Route;
use App\Modules\User\Controllers\Auth\LoginController;
use App\Modules\User\Controllers\Auth\RegisterController;
use App\Modules\User\Controllers\Auth\VerificationController;
use App\Modules\User\Controllers\Auth\OAuthAuthorizeController;
use App\Modules\User\Controllers\AdminController;
use App\Modules\User\Controllers\HomeController;
use App\Modules\User\Controllers\PhoneVerificationController;
use App\Modules\User\Controllers\Settings\ConnectedAppsController;

// ─── Language Switcher ───
Route::get('/lang/{locale}', function (string $locale) {
    $supported = array_keys(config('app.supported_locales', ['en' => [], 'id' => []]));
    if (in_array($locale, $supported)) {
        session(['locale' => $locale]);
        app()->setLocale($locale);
    }
    return redirect()->back();
})->name('lang.switch');

// ─── Home ───
Route::get('/', [HomeController::class, 'index'])->name('home');

// ─── Auth Routes ───
Route::middleware(['guest'])->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:10,1');
    Route::get('/register', [RegisterController::class, 'showRegistrationForm'])->name('register');
    Route::post('/register', [RegisterController::class, 'register'])->middleware('throttle:10,1');
});

Route::post('/logout', [LoginController::class, 'logout'])->name('logout')->middleware('auth');

// ─── OAuth (Mobile Login via Web) ───
Route::middleware(['auth'])->group(function () {
    Route::get('/oauth/authorize', [OAuthAuthorizeController::class, 'show'])->name('oauth.authorize');
    Route::post('/oauth/approve', [OAuthAuthorizeController::class, 'approve'])->name('oauth.approve');
    Route::post('/oauth/deny', [OAuthAuthorizeController::class, 'deny'])->name('oauth.deny');
});

// ─── Email Verification ───
Route::middleware(['auth'])->group(function () {
    Route::get('/email/verify', [VerificationController::class, 'show'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [VerificationController::class, 'verify'])->name('verification.verify');
    Route::post('/email/resend', [VerificationController::class, 'resend'])->name('verification.resend')->middleware('throttle:5,1');
});

// ─── User Routes ───
Route::middleware(['auth'])->prefix('user')->name('user.')->group(function () {
    // Profile
    Route::get('/profile', [HomeController::class, 'profile'])->name('profile');
    Route::put('/profile', [HomeController::class, 'updateProfile'])->name('profile.update');
    Route::get('/profile/check-username', [HomeController::class, 'checkUsername'])->name('profile.check-username');

    // Notifications
    Route::get('/notifications', [HomeController::class, 'notifications'])->name('notifications');
    Route::post('/notifications/{id}/read', [HomeController::class, 'markNotificationRead'])->name('notification.read');

    // Phone Verification
    Route::get('/phone-verify', [PhoneVerificationController::class, 'show'])->name('phone-verify');
    Route::post('/phone-verify/send', [PhoneVerificationController::class, 'sendCode'])->name('phone-verify.send')->middleware('throttle:5,1');
    Route::post('/phone-verify/verify', [PhoneVerificationController::class, 'verify'])->name('phone-verify.verify');
    Route::post('/phone-verify/resend', [PhoneVerificationController::class, 'resend'])->name('phone-verify.resend')->middleware('throttle:5,1');

    // Settings — Connected Apps (OAuth device management)
    Route::get('/settings/connected-apps', [ConnectedAppsController::class, 'index'])->name('settings.connected-apps');
    Route::post('/settings/connected-apps/{family}/revoke', [ConnectedAppsController::class, 'revoke'])->name('settings.connected-apps.revoke');
    Route::post('/settings/connected-apps/revoke-all', [ConnectedAppsController::class, 'revokeAll'])->name('settings.connected-apps.revoke-all');
});

// ─── Admin Routes ───
Route::middleware(['auth', 'admin.web'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');

    // Profile
    Route::get('/profile', [AdminController::class, 'profile'])->name('profile');
    Route::put('/profile', [AdminController::class, 'updateProfile'])->name('profile.update');
    Route::get('/profile/check-username', [AdminController::class, 'checkUsername'])->name('profile.check-username');

    // Notifications
    Route::get('/notifications', [AdminController::class, 'notifications'])->name('notifications');
    Route::post('/notifications/{id}/read', [AdminController::class, 'markNotificationRead'])->name('notification.read');

    // Users Management
    Route::get('/users', [AdminController::class, 'users'])->name('users.index');
    Route::get('/users/{user}/stats', [AdminController::class, 'userStats'])->name('users.stats');

    // Reviews Management
    Route::get('/reviews', [AdminController::class, 'adminReviews'])->name('reviews.index');
});

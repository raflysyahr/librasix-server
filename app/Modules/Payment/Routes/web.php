<?php

use App\Modules\Payment\Controllers\WalletController;
use App\Modules\Payment\Controllers\PaymentController;
use App\Modules\Payment\Controllers\Admin\WithdrawalController;
use Illuminate\Support\Facades\Route;

// ─── Midtrans Notification (no middleware — called by Midtrans server) ───
Route::post('/midtrans/notification', [PaymentController::class, 'notification'])
    ->withoutMiddleware(['web', 'csrf']);

// ─── User Wallet Routes ───
Route::middleware(['auth', 'verified', 'user.role'])->prefix('user/wallet')->name('user.wallet.')->group(function () {
    Route::get('/', [WalletController::class, 'index'])->name('index');
    Route::post('/topup', [WalletController::class, 'topup'])->name('topup');
    Route::get('/payment', [WalletController::class, 'paymentPage'])->name('payment');
    Route::get('/check-status', [WalletController::class, 'checkStatus'])->name('check-status');
    Route::post('/cancel/{orderId}', [WalletController::class, 'cancel'])->name('cancel');
    Route::post('/withdraw', [WalletController::class, 'withdraw'])->name('withdraw');
});

// ─── Admin Withdrawal Routes ───
Route::middleware(['auth', 'admin.web'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/withdrawals', [WithdrawalController::class, 'index'])->name('withdrawals.index');
    Route::post('/withdrawals/{id}/approve', [WithdrawalController::class, 'approve'])->name('withdrawals.approve');
    Route::post('/withdrawals/{id}/reject', [WithdrawalController::class, 'reject'])->name('withdrawals.reject');
});

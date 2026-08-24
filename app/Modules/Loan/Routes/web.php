<?php

use App\Modules\Loan\Controllers\LoanController;
use App\Modules\Loan\Controllers\ReportController;
use App\Modules\Loan\Models\Booking;
use Illuminate\Support\Facades\Route;

// ─── User Routes ───
Route::middleware(['auth', 'verified', 'user.role'])->prefix('user')->name('user.')->group(function () {
    // Dashboard
    Route::get('/dashboard', [LoanController::class, 'userDashboard'])->name('dashboard');

    // Wishlist
    Route::get('/wishlist', [LoanController::class, 'myWishlist'])->name('wishlist');
    Route::post('/books/{book}/wishlist', [LoanController::class, 'addToWishlist'])->name('wishlist.add');
    Route::delete('/wishlist/{wishlist}', [LoanController::class, 'removeFromWishlist'])->name('wishlist.remove');

    // Loans
    Route::get('/loans', [LoanController::class, 'myLoans'])->name('loans');
    Route::get('/loans/{loan}', [LoanController::class, 'showLoan'])->name('loan.show');
    Route::get('/loans/{loan}/print', [LoanController::class, 'printTicket'])->name('loan.print');

    // Loan requests
    Route::post('/books/{book}/request', [LoanController::class, 'requestLoan'])
        ->name('request-loan')->middleware('throttle:10,1');
    Route::delete('/books/{book}/request', [LoanController::class, 'cancelLoanRequest'])
        ->name('loan-requests.cancel');

    // Bookings
    Route::post('/books/{book}/book', [LoanController::class, 'bookLoan'])
        ->name('book-loan')->middleware('throttle:10,1');
    Route::get('/bookings', [LoanController::class, 'myBookings'])->name('bookings');
    Route::post('/bookings/{booking}/cancel', [LoanController::class, 'cancelBooking'])->name('booking.cancel');

    // Loan actions
    Route::put('/loans/{loan}/bookmark', [LoanController::class, 'updateBookmark'])->name('loan.bookmark');
    Route::put('/loans/{loan}/extend', [LoanController::class, 'extendLoan'])->name('loan.extend');
    Route::post('/loans/{loan}/pay-deposit', [LoanController::class, 'payDeposit'])->name('loan.pay-deposit');
    Route::post('/loans/{loan}/pay-fine', [LoanController::class, 'payFineUser'])->name('loan.pay-fine');
});

// ─── Scanner Routes (device perpustakaan, auth via Sanctum Bearer token) ───
// Token scan: `php artisan scanner:token --user=<email admin>` → PAT ability 'admin'.
// CSRF tetap di-exclude di bootstrap (scanner/*), tapi auth sekarang wajib
// Authorization: Bearer {id}|{token} (sama mekanisme dengan OAuth mobile).
Route::post('/scanner/verify-qr', [LoanController::class, 'verifyLoanQrScanner'])
    ->name('scanner.verifyQr')
    ->middleware(['auth:sanctum', 'scanner.api', 'throttle:scanner-verify']);

// ─── Admin Routes ───
Route::middleware(['auth', 'admin.web'])->prefix('admin')->name('admin.')->group(function () {
    // Loans
    Route::get('/loans', [LoanController::class, 'adminLoans'])->name('loans.index');
    Route::get('/loan-requests', [LoanController::class, 'adminRequests'])->name('loan-requests');
    Route::post('/loan-requests/{loanRequest}/approve', [LoanController::class, 'approveLoan'])
        ->name('loan-requests.approve');
    Route::post('/loan-requests/{loanRequest}/reject', [LoanController::class, 'rejectLoan'])
        ->name('loan-requests.reject');
    Route::post('/loans/{loan}/return', [LoanController::class, 'returnLoan'])->name('loans.return');
    Route::post('/loans/{loan}/pay-fine', [LoanController::class, 'payFine'])->name('loans.pay-fine');

    // Bookings
    Route::get('/bookings', [LoanController::class, 'adminBookings'])->name('bookings');
    Route::post('/bookings/{booking}/cancel', [LoanController::class, 'adminCancelBooking'])
        ->name('bookings.cancel');

    // Fines
    Route::get('/fines', [LoanController::class, 'fines'])->name('loans.fines');

    // Reports
    Route::get('/reports/loans', [ReportController::class, 'loans'])->name('reports.loans');
    Route::get('/reports/books', [ReportController::class, 'books'])->name('reports.books');
    Route::get('/reports/fines', [ReportController::class, 'fines'])->name('reports.fines');
    Route::get('/reports/users', [ReportController::class, 'users'])->name('reports.users');

    // Auto-expire bookings
    Route::get('/api/expire-bookings', function () {
        $count = Booking::expireOldActiveBookings();
        return response()->json(['expired' => $count]);
    })->name('api.expire-bookings');
});

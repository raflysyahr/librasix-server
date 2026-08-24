<?php

use App\Modules\Review\Controllers\ReviewController;
use Illuminate\Support\Facades\Route;

// ─── User Review Routes ───
Route::middleware(['auth', 'verified', 'user.role'])->prefix('user')->name('user.')->group(function () {
    Route::post('/books/{book}/reviews', [ReviewController::class, 'store'])
        ->name('reviews.store')->middleware('throttle:10,1');
    Route::put('/reviews/{review}', [ReviewController::class, 'update'])
        ->name('reviews.update');
});

// ─── Admin Review Routes ───
Route::middleware(['auth', 'admin.web'])->prefix('admin')->name('admin.')->group(function () {
    Route::delete('/reviews/{review}', [ReviewController::class, 'destroy'])
        ->name('reviews.destroy');
});

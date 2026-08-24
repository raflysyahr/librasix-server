<?php

use App\Http\Controllers\SetupController;

// Setup routes - PALING ATAS, tanpa middleware
Route::get('/setup', [SetupController::class, 'index'])->name('setup.index');
Route::post('/setup', [SetupController::class, 'saveDatabase'])->name('setup.save');
Route::post('/setup/test-db', [SetupController::class, 'testDatabase'])->name('setup.test-db');
Route::get('/setup/admin', [SetupController::class, 'admin'])->name('setup.admin');
Route::post('/setup/admin', [SetupController::class, 'admin'])->name('setup.admin.submit');
Route::get('/setup/settings', [SetupController::class, 'settings'])->name('setup.settings');
Route::post('/setup/settings', [SetupController::class, 'settings'])->name('setup.settings.save');
Route::get('/setup/complete', [SetupController::class, 'complete'])->name('setup.complete');

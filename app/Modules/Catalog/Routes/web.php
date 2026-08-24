<?php

use Illuminate\Support\Facades\Route;
use App\Modules\Catalog\Controllers\BookController;
use App\Modules\Catalog\Controllers\AuthorController;
use App\Modules\Catalog\Controllers\PublisherController;
use App\Modules\Catalog\Controllers\CategoryController;

// ─── Public Routes ───
Route::get('/books', [BookController::class, 'index'])->name('books.index');
Route::get('/books/fetch', [BookController::class, 'publicFetch'])->name('books.fetch');
Route::get('/books/{book:slug}', [BookController::class, 'show'])->name('books.show');
Route::get('/books/{book:slug}/ebook', [BookController::class, 'viewEbook'])->name('books.ebook')->middleware('auth');
Route::get('/books/{book:slug}/ebook/stream', [BookController::class, 'streamEbook'])->name('books.ebook.stream')->middleware(['auth', 'signed']);

Route::get('/authors', [AuthorController::class, 'publicIndex'])->name('authors.index');
Route::get('/authors/fetch', [AuthorController::class, 'publicFetch'])->name('authors.fetch');

Route::get('/publishers', [PublisherController::class, 'publicIndex'])->name('publishers.index');

Route::get('/categories', [CategoryController::class, 'publicIndex'])->name('categories.index');
Route::get('/categories/fetch', [CategoryController::class, 'publicFetch'])->name('categories.fetch');
Route::get('/categories/{category:slug}', [CategoryController::class, 'publicShow'])->name('categories.show');

// ─── Admin Routes ───
Route::middleware(['auth', 'admin.web'])->prefix('admin')->name('admin.')->group(function () {
    // Books Management
    Route::get('/books/search', [BookController::class, 'adminSearch'])->name('books.search')->middleware('throttle:20,1');
    Route::resource('books', BookController::class)->except(['show']);

    // Authors, Publishers, Categories
    Route::resource('authors', AuthorController::class)->except(['show']);
    Route::resource('publishers', PublisherController::class)->except(['show']);
    Route::resource('categories', CategoryController::class)->except(['show']);
});

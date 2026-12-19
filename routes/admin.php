<?php

use App\Http\Controllers\AdminController;
use Illuminate\Support\Facades\Route;

/*
| Navigasi Admin (SRS 5.3.1 - B)
*/
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');

    // UC-12 Kelola Destinasi (CRUD + ubah status publikasi + gambar)
    Route::get('/destinasi', [AdminController::class, 'destinations'])->name('destinations');
    Route::get('/destinasi/tambah', [AdminController::class, 'createDestination'])->name('destinations.create');
    Route::post('/destinasi', [AdminController::class, 'storeDestination'])->middleware('throttle:admin')->name('destinations.store');
    Route::get('/destinasi/{destination}/ubah', [AdminController::class, 'editDestination'])->name('destinations.edit');
    Route::put('/destinasi/{destination}', [AdminController::class, 'updateDestination'])->middleware('throttle:admin')->name('destinations.update');
    Route::patch('/destinasi/{destination}/status', [AdminController::class, 'updateStatus'])->middleware('throttle:admin')->name('destinations.status');
    Route::delete('/destinasi/{destination}', [AdminController::class, 'deleteDestination'])->middleware('throttle:admin')->name('destinations.delete');
    Route::delete('/gambar/{image}', [AdminController::class, 'deleteImage'])->middleware('throttle:admin')->name('images.delete');

    // UC-13 Kelola Kategori, Event & Kuliner
    Route::get('/kategori', [AdminController::class, 'categories'])->name('categories');
    Route::post('/kategori', [AdminController::class, 'storeCategory'])->middleware('throttle:admin')->name('categories.store');
    Route::put('/kategori/{category}', [AdminController::class, 'updateCategory'])->middleware('throttle:admin')->name('categories.update');
    Route::delete('/kategori/{category}', [AdminController::class, 'deleteCategory'])->middleware('throttle:admin')->name('categories.delete');
    Route::get('/event-kuliner', [AdminController::class, 'eventKuliner'])->name('event-kuliner');

    // UC-14 Moderasi Review
    Route::get('/review', [AdminController::class, 'reviews'])->name('reviews');
    Route::patch('/review/{review}', [AdminController::class, 'moderateReview'])->middleware('throttle:admin')->name('reviews.moderate');
});

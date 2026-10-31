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
    Route::post('/destinasi', [AdminController::class, 'storeDestination'])->name('destinations.store');
    Route::get('/destinasi/{destination}/ubah', [AdminController::class, 'editDestination'])->name('destinations.edit');
    Route::put('/destinasi/{destination}', [AdminController::class, 'updateDestination'])->name('destinations.update');
    Route::patch('/destinasi/{destination}/status', [AdminController::class, 'updateStatus'])->name('destinations.status');
    Route::delete('/destinasi/{destination}', [AdminController::class, 'deleteDestination'])->name('destinations.delete');
    Route::delete('/gambar/{image}', [AdminController::class, 'deleteImage'])->name('images.delete');

    // UC-13 Kelola Kategori, Event & Kuliner
    Route::get('/kategori', [AdminController::class, 'categories'])->name('categories');
    Route::post('/kategori', [AdminController::class, 'storeCategory'])->name('categories.store');
    Route::put('/kategori/{category}', [AdminController::class, 'updateCategory'])->name('categories.update');
    Route::delete('/kategori/{category}', [AdminController::class, 'deleteCategory'])->name('categories.delete');
    Route::get('/event-kuliner', [AdminController::class, 'eventKuliner'])->name('event-kuliner');

    // UC-14 Moderasi Review
    Route::get('/review', [AdminController::class, 'reviews'])->name('reviews');
    Route::patch('/review/{review}', [AdminController::class, 'moderateReview'])->name('reviews.moderate');
});

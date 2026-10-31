<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\TripPlannerController;
use Illuminate\Support\Facades\Route;

/*
| Navigasi Pengunjung & Wisatawan (SRS 5.3.1 - A)
*/
Route::get('/', [PublicController::class, 'home'])->name('home');                                  // Beranda
Route::get('/explore', [PublicController::class, 'explore'])->name('explore');                    // UC-04 Explore Sanur
Route::get('/cari', [PublicController::class, 'search'])->name('search');                         // UC-05 Smart Search & Filter
Route::get('/destinasi/{slug}', [PublicController::class, 'detail'])->name('destination.detail'); // UC-06 Detail Destinasi
Route::get('/rekomendasi', [PublicController::class, 'recommendation'])->name('recommendation');  // UC-07 Rekomendasi Rule-Based

// UC-08 Trip Planner (publik; draft disimpan sementara di session)
Route::prefix('trip-planner')->name('planner.')->group(function () {
    Route::get('/', [TripPlannerController::class, 'index'])->name('index');
    Route::post('/generate', [TripPlannerController::class, 'generate'])->name('generate');
    Route::get('/hasil', [TripPlannerController::class, 'result'])->name('result');
    Route::post('/pilihan/{destination}', [TripPlannerController::class, 'togglePick'])->name('pick');
    Route::delete('/pilihan', [TripPlannerController::class, 'clearPicks'])->name('picks.clear');
    // Tombol "Simpan Itinerary": belum login -> diarahkan ke Login, lalu kembali ke hasil.
    Route::get('/simpan', [TripPlannerController::class, 'saveIntent'])->middleware('auth')->name('save-intent');
});

// UC-01, UC-02, UC-03 Autentikasi
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
    Route::get('/registrasi', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/registrasi', [AuthController::class, 'register'])->name('register.post');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

require __DIR__.'/traveler.php';
require __DIR__.'/admin.php';

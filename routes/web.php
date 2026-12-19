<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\GoogleFotoController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\Security\CspReportController;
use App\Http\Controllers\TripPlannerController;
use Illuminate\Support\Facades\Route;

/*
| Navigasi Pengunjung & Wisatawan (SRS 5.3.1 - A)
*/
Route::get('/', [PublicController::class, 'home'])->name('home');                                  // Beranda
Route::get('/explore', [PublicController::class, 'explore'])->name('explore');                    // UC-04 Explore Sanur
Route::get('/cari', [PublicController::class, 'search'])->name('search');                         // UC-05 Smart Search & Filter
Route::get('/destinasi/{slug}', [PublicController::class, 'detail'])->where('slug', '[A-Za-z0-9\-]+')->name('destination.detail'); // UC-06 Detail Destinasi
Route::get('/foto-tempat/{slug}/{n}', [GoogleFotoController::class, 'show'])->where(['slug' => '[A-Za-z0-9\-]+', 'n' => '[0-3]'])->middleware('throttle:120,1')->name('foto.google'); // foto asli Google Maps
Route::get('/rekomendasi', [PublicController::class, 'recommendation'])->name('recommendation');  // UC-07 Rekomendasi Rule-Based

// UC-08 Trip Planner: form & pilihan destinasi publik; Generate, hasil, dan Google Maps wajib login.
Route::prefix('trip-planner')->name('planner.')->group(function () {
    Route::get('/', [TripPlannerController::class, 'index'])->name('index');
    Route::post('/generate', [TripPlannerController::class, 'generate'])->middleware('throttle:planner')->name('generate');
    Route::get('/hasil', [TripPlannerController::class, 'result'])->middleware('auth')->name('result');
    Route::get('/lanjutkan', [TripPlannerController::class, 'resume'])->middleware(['auth', 'throttle:planner'])->name('resume');
    Route::post('/pilihan/{destination}', [TripPlannerController::class, 'togglePick'])->middleware('throttle:planner')->name('pick');
});

// Bahasa tampilan: id / en (asli) atau bahasa lain via Google Translate; "auto" = ikuti perangkat.
Route::get('/bahasa/{code}', LanguageController::class)
    ->where('code', '[A-Za-z]{2,3}(-[A-Za-z0-9]{2,8}){0,2}|auto')->middleware('throttle:personal')->name('language.switch');

// UC-01, UC-02, UC-03 Autentikasi
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post'); // dibatasi 5x/menit di LoginRequest
    Route::get('/registrasi', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/registrasi', [AuthController::class, 'register'])->middleware('throttle:register')->name('register.post');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Laporan pelanggaran Content-Security-Policy dari browser (tanpa CSRF, dibatasi 20/menit per IP).
Route::post('/csp-report', CspReportController::class)
    ->middleware('throttle:csp-report')->name('security.csp-report');

require __DIR__.'/traveler.php';
require __DIR__.'/admin.php';

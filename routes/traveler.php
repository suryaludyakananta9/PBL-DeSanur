<?php

use App\Http\Controllers\TravelerController;
use Illuminate\Support\Facades\Route;

/*
| Fitur khusus Wisatawan (SRS 5.3.1 - A: Favorit, Itinerary Saya, Profil)
*/
Route::middleware(['auth', 'wisatawan'])->name('traveler.')->group(function () {
    // UC-10 Kelola Favorit
    Route::get('/favorit', [TravelerController::class, 'favorites'])->name('favorites');
    Route::post('/destinasi/{destination}/favorit', [TravelerController::class, 'toggleFavorite'])->name('favorite.toggle');

    // UC-11 Beri Review
    Route::post('/destinasi/{destination}/review', [TravelerController::class, 'storeReview'])->name('review.store');

    // UC-09 Simpan dan Kelola Itinerary
    Route::get('/itinerary-saya', [TravelerController::class, 'itineraries'])->name('itineraries');
    Route::post('/itinerary-saya', [TravelerController::class, 'storeItinerary'])->name('itinerary.store');
    Route::get('/itinerary-saya/{itinerary}', [TravelerController::class, 'showItinerary'])->name('itinerary.show');
    Route::put('/itinerary-saya/{itinerary}', [TravelerController::class, 'updateItinerary'])->name('itinerary.update');
    Route::delete('/itinerary-saya/{itinerary}', [TravelerController::class, 'deleteItinerary'])->name('itinerary.delete');

    // Profil
    Route::get('/profil', [TravelerController::class, 'profile'])->name('profile');
    Route::put('/profil', [TravelerController::class, 'updateProfile'])->name('profile.update');
});

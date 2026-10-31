<?php

use App\Models\Favorite;
use App\Models\Itinerary;
use App\Models\Review;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Storage;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
| KNF-05 Reliability — mekanisme backup data transaksi pengguna
| (favorit, review, itinerary + item). File JSON disimpan di storage/app/backups.
| Jalankan manual: php artisan desanur:backup
*/
Artisan::command('desanur:backup {--keep=14 : Jumlah file backup terbaru yang disimpan}', function () {
    $payload = [
        'generated_at' => now()->toIso8601String(),
        'favorites' => Favorite::orderBy('id')->get()->toArray(),
        'reviews' => Review::orderBy('id')->get()->toArray(),
        'itineraries' => Itinerary::with('items')->orderBy('id')->get()->toArray(),
    ];
    $path = 'backups/desanur-'.now()->format('Ymd-His').'.json';
    Storage::disk('local')->put($path, json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

    $files = collect(Storage::disk('local')->files('backups'))->sort()->values();
    $files->slice(0, max(0, $files->count() - (int) $this->option('keep')))->each(fn ($f) => Storage::disk('local')->delete($f));

    $this->info("Backup tersimpan: storage/app/{$path} (".count($payload['favorites']).' favorit, '.count($payload['reviews']).' review, '.count($payload['itineraries']).' itinerary)');
})->purpose('Backup data favorit, review, dan itinerary (KNF-05)');

Schedule::command('desanur:backup')->dailyAt('02:00');

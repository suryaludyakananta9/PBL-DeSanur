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
| KNF-05 Reliability: mekanisme backup data transaksi pengguna
| (favorit, review, itinerary + item). File JSON disimpan di storage/app/backups.
| Jalankan manual: php artisan desanur:backup
| Pulihkan: php artisan desanur:restore [nama-file.json]
| Jadwal harian 02.00 hanya berjalan bila Laravel scheduler aktif
| (php artisan schedule:work, atau cron / Task Scheduler yang memanggil schedule:run tiap menit).
*/
Artisan::command('desanur:backup {--keep=14 : Jumlah file backup terbaru yang disimpan}', function () {
    $payload = [
        'generated_at' => now()->toIso8601String(),
        // Nilai mentah kolom database (tanpa atribut tambahan) agar bisa dipulihkan dengan desanur:restore.
        'favorites' => Favorite::orderBy('id')->get()->map->getAttributes()->all(),
        'reviews' => Review::orderBy('id')->get()->map->getAttributes()->all(),
        'itineraries' => Itinerary::with('items')->orderBy('id')->get()
            ->map(fn ($it) => $it->getAttributes() + ['items' => $it->items->map->getAttributes()->all()])->all(),
    ];
    $path = 'backups/desanur-'.now()->format('Ymd-His').'.json';
    Storage::disk('local')->put($path, json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

    $files = collect(Storage::disk('local')->files('backups'))->sort()->values();
    $files->slice(0, max(0, $files->count() - (int) $this->option('keep')))->each(fn ($f) => Storage::disk('local')->delete($f));

    $this->info("Backup tersimpan: storage/app/{$path} (".count($payload['favorites']).' favorit, '.count($payload['reviews']).' review, '.count($payload['itineraries']).' itinerary)');
})->purpose('Backup data favorit, review, dan itinerary (KNF-05)');

Schedule::command('desanur:backup')->dailyAt('02:00');

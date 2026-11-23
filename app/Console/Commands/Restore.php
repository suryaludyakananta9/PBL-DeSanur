<?php

namespace App\Console\Commands;

use App\Models\Destination;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * KNF-05 Reliability: pulihkan favorit, review, dan itinerary dari file
 * backup `php artisan desanur:backup` (storage/app/backups/*.json).
 *
 * Aturan pemulihan (aman diulang):
 * - Data di database yang tidak ada di backup TIDAK dihapus.
 * - Baris dengan id yang sama ditimpa isinya dari backup.
 * - Baris dilewati bila akun/destinasinya sudah tidak ada, atau bila id-nya
 *   sudah dipakai akun lain (mencegah menimpa data milik orang lain).
 */
class Restore extends Command
{
    protected $signature = 'desanur:restore
        {file? : Nama file di storage/app/backups (default: backup terbaru)}
        {--force : Jalankan tanpa konfirmasi}';

    protected $description = 'Pulihkan data favorit, review, dan itinerary dari file backup (KNF-05)';

    /** @var array<string, array{0:int,1:int}> [dipulihkan, dilewati] per jenis data */
    private array $report = [];

    public function handle(): int
    {
        $disk = Storage::disk('local');
        $file = $this->argument('file')
            ? 'backups/'.basename((string) $this->argument('file'))
            : collect($disk->files('backups'))->filter(fn ($f) => str_ends_with($f, '.json'))->sort()->last();

        if (! $file || ! $disk->exists($file)) {
            $this->error('File backup tidak ditemukan. Buat dulu dengan: php artisan desanur:backup');

            return self::FAILURE;
        }

        $data = json_decode((string) $disk->get($file), true);
        if (! is_array($data) || ! collect(['favorites', 'reviews', 'itineraries'])->every(fn ($k) => is_array($data[$k] ?? null))) {
            $this->error("Isi {$file} bukan format backup DeSanur.");

            return self::FAILURE;
        }

        $this->info("Backup: storage/app/{$file} (dibuat ".($data['generated_at'] ?? 'tanpa tanggal').')');
        $this->line(count($data['favorites']).' favorit, '.count($data['reviews']).' review, '.count($data['itineraries']).' itinerary.');
        if (! $this->option('force') && ! $this->confirm('Pulihkan data ini? Baris dengan id yang sama akan ditimpa; data lain tidak dihapus.')) {
            $this->warn('Dibatalkan.');

            return self::SUCCESS;
        }

        $users = User::pluck('id')->flip();
        $destinations = Destination::pluck('id')->flip();

        DB::transaction(function () use ($data, $users, $destinations) {
            $this->restoreFavorites($data['favorites'], $users, $destinations);
            $this->restoreReviews($data['reviews'], $users, $destinations);
            $this->restoreItineraries($data['itineraries'], $users, $destinations);
        });

        $this->table(['Data', 'Dipulihkan', 'Dilewati'], collect($this->report)->map(fn ($r, $k) => [$k, $r[0], $r[1]])->values()->all());
        $this->info('Pemulihan selesai.');

        return self::SUCCESS;
    }

    private function restoreFavorites(array $rows, $users, $destinations): void
    {
        foreach ($rows as $row) {
            if (! $this->owned($row, $users, $destinations)) {
                $this->count('Favorit', false);

                continue;
            }
            DB::table('favorites')->updateOrInsert(
                ['user_id' => (int) $row['user_id'], 'destination_id' => (int) $row['destination_id']],
                ['created_at' => $this->time($row['created_at'] ?? null)],
            );
            $this->count('Favorit', true);
        }
    }

    private function restoreReviews(array $rows, $users, $destinations): void
    {
        foreach ($rows as $row) {
            $valid = $this->owned($row, $users, $destinations)
                && in_array($row['status'] ?? null, ['pending', 'approved', 'rejected'], true)
                && (int) ($row['rating'] ?? 0) >= 1 && (int) $row['rating'] <= 5
                && $this->freeId('reviews', $row);
            if (! $valid) {
                $this->count('Review', false);

                continue;
            }
            DB::table('reviews')->updateOrInsert(['id' => (int) $row['id']], [
                'user_id' => (int) $row['user_id'],
                'destination_id' => (int) $row['destination_id'],
                'rating' => (int) $row['rating'],
                'comment' => (string) ($row['comment'] ?? ''),
                'status' => $row['status'],
                'created_at' => $this->time($row['created_at'] ?? null),
                'updated_at' => $this->time($row['updated_at'] ?? null),
            ]);
            $this->count('Review', true);
        }
    }

    private function restoreItineraries(array $rows, $users, $destinations): void
    {
        foreach ($rows as $row) {
            $valid = isset($row['id'], $row['user_id']) && $users->has((int) $row['user_id'])
                && trim((string) ($row['title'] ?? '')) !== '' && $this->freeId('itineraries', $row);
            if (! $valid) {
                $this->count('Itinerary', false);

                continue;
            }
            $id = (int) $row['id'];
            DB::table('itineraries')->updateOrInsert(['id' => $id], [
                'user_id' => (int) $row['user_id'],
                'title' => mb_substr((string) $row['title'], 0, 150),
                'duration_minutes' => (int) ($row['duration_minutes'] ?? 0),
                'created_at' => $this->time($row['created_at'] ?? null),
                'updated_at' => $this->time($row['updated_at'] ?? null),
            ]);
            $this->count('Itinerary', true);

            // Item diganti sesuai backup; urutan disusun ulang mulai dari 1.
            DB::table('itinerary_items')->where('itinerary_id', $id)->delete();
            $sequence = 0;
            foreach (collect($row['items'] ?? [])->sortBy('sequence') as $item) {
                if (! $destinations->has((int) ($item['destination_id'] ?? 0))) {
                    $this->count('Item itinerary', false);

                    continue;
                }
                DB::table('itinerary_items')->insert([
                    'itinerary_id' => $id,
                    'destination_id' => (int) $item['destination_id'],
                    'sequence' => ++$sequence,
                    'planned_duration' => max(1, (int) ($item['planned_duration'] ?? 60)),
                ]);
                $this->count('Item itinerary', true);
            }
        }
    }

    private function owned(array $row, $users, $destinations): bool
    {
        return $users->has((int) ($row['user_id'] ?? 0)) && $destinations->has((int) ($row['destination_id'] ?? 0));
    }

    /** id belum dipakai, atau dipakai baris milik akun yang sama. */
    private function freeId(string $table, array $row): bool
    {
        if (! isset($row['id'])) {
            return false;
        }
        $owner = DB::table($table)->where('id', (int) $row['id'])->value('user_id');

        return $owner === null || (int) $owner === (int) $row['user_id'];
    }

    /** Backup lama berisi ISO-8601 (UTC), backup baru berisi nilai mentah database. */
    private function time(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return Carbon::parse($value)->setTimezone(config('app.timezone'))->format('Y-m-d H:i:s');
    }

    private function count(string $type, bool $restored): void
    {
        $this->report[$type] ??= [0, 0];
        $this->report[$type][$restored ? 0 : 1]++;
    }
}

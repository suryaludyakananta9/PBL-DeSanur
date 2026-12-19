<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Destination;
use App\Models\Itinerary;
use App\Models\ItineraryItem;
use App\Models\User;
use App\Support\Format;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Trip Planner (KF-08 / UC-08) dan Simpan & Kelola Itinerary (KF-09 / UC-09).
 *
 * Aturan (lihat config/desanur.php -> durations & planner):
 *  - Durasi: 3 jam (180), 5 jam (300), 1 hari (480 menit aktivitas).
 *  - Total waktu = Σ estimasi kunjungan + jeda transfer tetap antar destinasi.
 *  - Total biaya (Σ harga minimum) tidak boleh melebihi budget.
 *  - Destinasi pilihan pengguna diprioritaskan; sisa waktu dapat dilengkapi
 *    otomatis memakai skor RecommendationService.
 *  - Untuk 5 jam & 1 hari, minimal 1 destinasi Kuliner (bila tersedia & muat).
 *  - Urutan: nearest-neighbour garis lurus (bukan optimasi rute kompleks).
 *  - Peta: marker + nomor urutan + garis lurus + tombol "Buka di Google Maps".
 */
class ItineraryService
{
    public function __construct(private RecommendationService $recommendation) {}

    public function transferMinutes(): int
    {
        return (int) config('desanur.planner.transfer_minutes');
    }

    public function visitMinutes(Destination $d): int
    {
        return $d->estimated_visit_minutes ?: (int) config('desanur.planner.default_visit_minutes');
    }

    /** Total menit yang terpakai untuk sekumpulan destinasi (kunjungan + transfer). */
    public function usedMinutes(Collection $destinations): int
    {
        $count = $destinations->count();

        return $destinations->sum(fn (Destination $d) => $this->visitMinutes($d))
            + max(0, $count - 1) * $this->transferMinutes();
    }

    /**
     * Susun draft itinerary.
     *
     * @param  array{duration: string, budget: float|int, zone?: ?string, interests?: array, start?: string, autofill?: bool}  $criteria
     * @param  int[]  $pinnedIds  destinasi yang dipilih pengguna (urutan pilihan)
     * @param  array{lat: float, lng: float}|null  $origin  lokasi pengguna (opsional)
     * @return array{ok: bool, message: ?string, draft: ?array}
     */
    public function generate(array $criteria, array $pinnedIds = [], ?array $origin = null): array
    {
        $durationKey = $criteria['duration'];
        $limit = (int) config("desanur.durations.$durationKey.minutes");
        $maxStops = (int) config("desanur.durations.$durationKey.max_stops");
        $budget = (float) $criteria['budget'];
        $autofill = $criteria['autofill'] ?? true;

        // 1. Destinasi pilihan pengguna (harus published & punya koordinat untuk peta).
        $pinned = Destination::published()->with(['category', 'images'])
            ->whereIn('id', $pinnedIds)->whereNotNull('latitude')->whereNotNull('longitude')
            ->get()->sortBy(fn ($d) => array_search($d->id, $pinnedIds))->values();

        if ($pinned->count() > $maxStops) {
            return $this->fail(__('Maksimal :count destinasi untuk durasi :duration.', ['count' => $maxStops, 'duration' => __(config("desanur.durations.$durationKey.label"))]));
        }
        if ($this->usedMinutes($pinned) > $limit) {
            return $this->fail(__('Destinasi pilihanmu membutuhkan ±:minutes menit, melebihi durasi :duration. Kurangi destinasi atau pilih durasi lebih panjang.', ['minutes' => $this->usedMinutes($pinned), 'duration' => __(config("desanur.durations.$durationKey.label"))]));
        }
        $cost = fn (Collection $c) => $c->sum(fn ($d) => (float) ($d->price_min ?? 0));
        if ($cost($pinned) > $budget) {
            return $this->fail(__('Estimasi biaya destinasi pilihanmu (:cost) melebihi budget.', ['cost' => Format::rupiah($cost($pinned))]));
        }

        $selected = $pinned;

        // 2. Lengkapi otomatis memakai skor rekomendasi.
        if ($autofill || $selected->isEmpty()) {
            $candidates = $this->recommendation->recommend([
                'budget' => $budget,
                'duration' => $durationKey,
                'zone' => $criteria['zone'] ?? null,
                'interests' => $criteria['interests'] ?? [],
            ], 0)->filter(fn ($r) => $r['destination']->hasCoordinates())
                ->reject(fn ($r) => $selected->contains('id', $r['destination']->id))
                ->values();

            $fits = function (Destination $d) use (&$selected, $limit, $maxStops, $budget, $cost) {
                $next = $selected->concat([$d]);

                return $next->count() <= $maxStops
                    && $this->usedMinutes($next) <= $limit
                    && $cost($next) <= $budget;
            };

            // Aturan kuliner untuk 5 jam & 1 hari.
            if (in_array($durationKey, config('desanur.planner.require_kuliner_for'), true)
                && ! $selected->contains(fn ($d) => $d->category?->slug === Category::KULINER)) {
                $kuliner = $candidates->first(fn ($r) => $r['destination']->category?->slug === Category::KULINER && $fits($r['destination']));
                if ($kuliner) {
                    $selected = $selected->concat([$kuliner['destination']]);
                }
            }

            foreach ($candidates as $r) {
                $d = $r['destination'];
                if ($selected->contains('id', $d->id)) {
                    continue;
                }
                if ($fits($d)) {
                    $selected = $selected->concat([$d]);
                }
            }
        }

        if ($selected->isEmpty()) {
            return $this->fail(__('Tidak ditemukan destinasi yang sesuai. Coba naikkan budget, ganti minat, atau pilih durasi lain.'));
        }

        // 3. Urutkan (nearest-neighbour garis lurus).
        $ordered = $this->order($selected, $origin, $pinned->first()?->id);

        $draft = [
            'duration' => $durationKey,
            'budget' => $budget,
            'zone' => $criteria['zone'] ?? null,
            'interests' => array_values($criteria['interests'] ?? []),
            'start' => $criteria['start'] ?? config('desanur.planner.default_start'),
            'items' => $ordered->map(fn ($d) => ['id' => $d->id, 'planned_duration' => $this->visitMinutes($d)])->values()->all(),
            'generated_at' => now()->toIso8601String(),
        ];

        return ['ok' => true, 'message' => null, 'draft' => $draft];
    }

    private function fail(string $message): array
    {
        return ['ok' => false, 'message' => $message, 'draft' => null];
    }

    /** Urutan sederhana nearest-neighbour berdasarkan jarak garis lurus. */
    public function order(Collection $destinations, ?array $origin = null, ?int $startId = null): Collection
    {
        $remaining = $destinations->values();
        if ($remaining->count() <= 1) {
            return $remaining;
        }

        if ($origin) {
            $current = $remaining->sortBy(fn ($d) => $this->distanceKm($origin['lat'], $origin['lng'], $d->latitude, $d->longitude))->first();
        } elseif ($startId) {
            $current = $remaining->firstWhere('id', $startId);
        } else {
            // Mulai dari titik paling utara (arah pesisir Sanur utara -> selatan).
            $current = $remaining->sortByDesc('latitude')->first();
        }

        $ordered = collect([$current]);
        $remaining = $remaining->reject(fn ($d) => $d->id === $current->id);

        while ($remaining->isNotEmpty()) {
            $next = $remaining->sortBy(fn ($d) => $this->distanceKm($current->latitude, $current->longitude, $d->latitude, $d->longitude))->first();
            $ordered->push($next);
            $remaining = $remaining->reject(fn ($d) => $d->id === $next->id);
            $current = $next;
        }

        return $ordered->values();
    }

    /**
     * Ubah draft (session) / itinerary tersimpan menjadi data tampilan lengkap.
     *
     * @param  array{duration: string, start?: string, items: array}  $draft
     */
    public function present(array $draft): array
    {
        $ids = collect($draft['items'])->pluck('id')->all();
        $destinations = Destination::with(['category', 'images'])->whereIn('id', $ids)->get()->keyBy('id');

        $durationKey = $draft['duration'];
        $limit = (int) config("desanur.durations.$durationKey.minutes", array_sum(array_column($draft['items'], 'planned_duration')));
        $time = Carbon::createFromFormat('H:i', $draft['start'] ?? config('desanur.planner.default_start'));

        $stops = [];
        $prev = null;
        $totalCost = 0;
        $totalDistance = 0;
        foreach (array_values($draft['items']) as $i => $item) {
            $d = $destinations->get($item['id']);
            if (! $d) {
                continue;
            }
            $leg = $prev && $prev->hasCoordinates() && $d->hasCoordinates()
                ? $this->distanceKm($prev->latitude, $prev->longitude, $d->latitude, $d->longitude) : null;
            if ($prev) {
                $time->addMinutes($this->transferMinutes());
            }
            $arrive = $time->format('H:i');
            $time->addMinutes((int) $item['planned_duration']);
            $totalCost += (float) ($d->price_min ?? 0);
            $totalDistance += $leg ?? 0;

            $stops[] = [
                'sequence' => count($stops) + 1,
                'destination' => $d,
                'planned_duration' => (int) $item['planned_duration'],
                'arrive' => $arrive,
                'depart' => $time->format('H:i'),
                'leg_km' => $leg !== null ? round($leg, 2) : null,
            ];
            $prev = $d;
        }

        $used = array_sum(array_column($stops, 'planned_duration')) + max(0, count($stops) - 1) * $this->transferMinutes();

        return [
            'duration_key' => $durationKey,
            'duration_label' => config("desanur.durations.$durationKey.label") ? __(config("desanur.durations.$durationKey.label")) : __(':count menit', ['count' => $limit]),
            'duration_minutes' => $limit,
            'used_minutes' => $used,
            'start' => $draft['start'] ?? config('desanur.planner.default_start'),
            'end' => $time->format('H:i'),
            'budget' => $draft['budget'] ?? null,
            'total_cost' => $totalCost,
            'total_distance_km' => round($totalDistance, 1),
            'stops' => $stops,
            'has_unpriced' => collect($stops)->contains(fn ($s) => $s['destination']->price_min === null),
            'google_maps_url' => $this->googleMapsUrl(collect($stops)->pluck('destination')),
            'map' => collect($stops)->map(fn ($s) => array_merge($s['destination']->toMapArray(), [
                'seq' => $s['sequence'], 'arrive' => $s['arrive'], 'depart' => $s['depart'], 'planned' => $s['planned_duration'],
            ]))->values()->all(),
        ];
    }

    /**
     * URL rute Google Maps (eksternal). Titik awal dikosongkan agar Google Maps
     * otomatis memakai lokasi pengguna saat ini; JS di halaman menambahkan origin
     * bila lokasi realtime sudah didapat.
     */
    public function googleMapsUrl(Collection $destinations): string
    {
        $points = $destinations->filter(fn ($d) => $d->hasCoordinates())->map(fn ($d) => $d->latitude.','.$d->longitude)->values();
        if ($points->isEmpty()) {
            return 'https://www.google.com/maps/search/?api=1&query=Sanur+Bali';
        }
        $destination = $points->pop();
        $params = ['api' => 1, 'destination' => $destination, 'travelmode' => 'driving'];
        if ($points->isNotEmpty()) {
            $params['waypoints'] = $points->implode('|');
        }

        return 'https://www.google.com/maps/dir/?'.http_build_query($params);
    }

    /** Simpan draft menjadi itinerary (UC-09) dalam transaksi basis data (KNF-05). */
    public function save(User $user, string $title, array $draft): Itinerary
    {
        return DB::transaction(function () use ($user, $title, $draft) {
            $itinerary = Itinerary::createItinerary($user, $title, (int) config('desanur.durations.'.$draft['duration'].'.minutes'));
            $this->syncItems($itinerary, $draft['items']);

            return $itinerary;
        });
    }

    /** Ganti seluruh item (urutan baru) dalam transaksi. Operasi addDestination()/removeDestination(). */
    public function syncItems(Itinerary $itinerary, array $items): void
    {
        DB::transaction(function () use ($itinerary, $items) {
            $itinerary->items()->get()->each->removeDestination();
            foreach (array_values($items) as $i => $item) {
                ItineraryItem::addDestination($itinerary, (int) $item['id'], $i + 1, (int) $item['planned_duration']);
            }
            $itinerary->touch();
        });
    }

    /** Ubah itinerary tersimpan menjadi format draft agar bisa ditampilkan di peta. */
    public function draftFromItinerary(Itinerary $itinerary): array
    {
        $itinerary->loadMissing('items');
        $key = $itinerary->duration_key ?? '1hari';

        return [
            'duration' => $key,
            'budget' => null,
            'start' => config('desanur.planner.default_start'),
            'items' => $itinerary->items->map(fn ($i) => ['id' => $i->destination_id, 'planned_duration' => $i->planned_duration])->all(),
        ];
    }

    public function distanceKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $r = 6371;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return $r * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}

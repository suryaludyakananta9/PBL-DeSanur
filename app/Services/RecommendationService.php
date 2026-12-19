<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Destination;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Rekomendasi Rule-Based (KF-07 / UC-07).
 *
 * Alur (sesuai Use Case Specification UC-07):
 *  1. Periksa kriteria wajib (budget).
 *  2. Terapkan filter (published, ada data harga, harga <= budget, durasi muat, minat).
 *  3. Hitung skor kesesuaian (bobot di config/desanur.php -> scoring).
 *  4. Kembalikan daftar rekomendasi beserta alasan singkat.
 */
class RecommendationService
{
    /** Daftar minat (key => label). */
    public function interestOptions(): array
    {
        return collect(config('desanur.interests'))->map(fn ($i) => __($i['label']))->all();
    }

    public function zoneOptions(): array
    {
        return collect(config('desanur.zones'))->map(fn ($z) => __($z['label']))->all();
    }

    public function durationOptions(): array
    {
        return collect(config('desanur.durations'))->map(fn ($d) => __($d['label']))->all();
    }

    public function durationMinutes(?string $key): int
    {
        return (int) config('desanur.durations.'.$key.'.minutes', 480);
    }

    /** Filter SQL: destinasi cocok dengan minimal satu minat (dipakai di Cari & Filter). */
    public function applyInterestFilter(Builder $query, array $interestKeys): Builder
    {
        $interests = collect(config('desanur.interests'))->only($interestKeys);
        if ($interests->isEmpty()) {
            return $query;
        }

        $categorySlugs = $interests->pluck('categories')->flatten()->unique()->values()->all();
        $keywords = $interests->pluck('keywords')->flatten()->unique()->values()->all();
        $categoryIds = Category::whereIn('slug', $categorySlugs)->pluck('id')->all();

        return $query->where(function (Builder $q) use ($categoryIds, $keywords) {
            if ($categoryIds) {
                $q->orWhereIn('category_id', $categoryIds);
            }
            foreach ($keywords as $word) {
                $q->orWhere('name', \App\Support\Like::operator(), '%'.$word.'%')->orWhere('description', \App\Support\Like::operator(), '%'.$word.'%');
            }
        });
    }

    /** Minat apa saja (dari daftar yang dipilih) yang cocok dengan destinasi. */
    public function matchedInterests(Destination $destination, array $interestKeys): array
    {
        $text = Str::lower($destination->name.' '.$destination->description);
        $slug = $destination->category?->slug;
        $matched = [];

        foreach (collect(config('desanur.interests'))->only($interestKeys) as $key => $interest) {
            $byCategory = $slug && in_array($slug, $interest['categories'], true);
            $byKeyword = collect($interest['keywords'])->contains(fn ($w) => Str::contains($text, $w));
            if ($byCategory || $byKeyword) {
                $matched[$key] = $interest['label'];
            }
        }

        return $matched;
    }

    /**
     * Hitung rekomendasi.
     *
     * @param  array{budget: float|int, duration?: ?string, zone?: ?string, interests?: array}  $criteria
     * @return Collection<int, array{destination: Destination, score: int, reasons: array}>
     */
    public function recommend(array $criteria, ?int $limit = null): Collection
    {
        $budget = (float) $criteria['budget'];
        $durationKey = $criteria['duration'] ?? null;
        $durationMinutes = $durationKey ? $this->durationMinutes($durationKey) : null;
        $zone = $criteria['zone'] ?? null;
        $interests = array_values(array_filter($criteria['interests'] ?? []));
        $w = config('desanur.scoring');
        $defaultVisit = (int) config('desanur.planner.default_visit_minutes');

        // Filter wajib: published + data harga tersedia + harga minimum <= budget.
        $candidates = Destination::query()
            ->published()
            ->with(['category', 'images'])
            ->withAvg(['approvedReviews as rating_avg'], 'rating')
            ->whereNotNull('price_min')
            ->where('price_min', '<=', $budget)
            ->get();

        $results = $candidates->map(function (Destination $d) use ($budget, $durationMinutes, $durationKey, $zone, $interests, $w, $defaultVisit) {
            $reasons = [];
            $score = 0;

            // Durasi: kunjungan harus muat di durasi yang dipilih.
            $visit = $d->estimated_visit_minutes ?: $defaultVisit;
            if ($durationMinutes) {
                if ($visit > $durationMinutes) {
                    return null;
                }
                $label = mb_strtolower(__(config('desanur.durations.'.$durationKey.'.label')));
                if ($visit <= $durationMinutes / 2) {
                    $score += $w['duration_relaxed'];
                    $reasons[] = __('Kunjungan ±:visit, santai untuk trip :duration', ['visit' => $d->visit_label, 'duration' => $label]);
                } else {
                    $score += $w['duration_fit'];
                    $reasons[] = __('Kunjungan ±:visit, masih muat untuk :duration', ['visit' => $d->visit_label, 'duration' => $label]);
                }
            }

            // Minat (filter + skor).
            if ($interests) {
                $matched = $this->matchedInterests($d, $interests);
                if (! $matched) {
                    return null;
                }
                $score += $w['interest_match'];
                $reasons[] = __('Sesuai minat: :interests', ['interests' => implode(', ', array_map('__', $matched))]);
            } else {
                $score += $w['interest_neutral'];
            }

            // Budget (wajib).
            $isFree = (float) $d->price_min === 0.0 && (float) ($d->price_max ?? 0) === 0.0;
            if ($isFree || ($d->price_max !== null && $d->price_max <= $budget)) {
                $score += $w['budget_full'];
                $reasons[] = $isFree ? __('Gratis, aman untuk budget kamu') : __('Seluruh kisaran harga masuk budget');
            } else {
                $score += $w['budget_partial'];
                $reasons[] = __('Harga mulai :price masih dalam budget', ['price' => $d->price_label]);
            }

            // Lokasi.
            if ($zone) {
                if ($d->zone === $zone) {
                    $score += $w['location_match'];
                    $reasons[] = __('Berada di :zone', ['zone' => $d->zone_label]);
                }
            } else {
                $score += $w['location_neutral'];
            }

            return [
                'destination' => $d,
                'score' => min(100, $score),
                'reasons' => $reasons,
                'visit' => $visit,
            ];
        })->filter()->sortBy([
            ['score', 'desc'],
            [fn ($a, $b) => ($b['destination']->rating_avg ?? 0) <=> ($a['destination']->rating_avg ?? 0)],
            [fn ($a, $b) => $a['destination']->price_min <=> $b['destination']->price_min],
        ])->values();

        $limit ??= (int) $w['max_results'];

        return $limit > 0 ? $results->take($limit) : $results;
    }
}

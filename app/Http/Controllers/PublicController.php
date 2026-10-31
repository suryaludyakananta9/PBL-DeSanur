<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Destination;
use App\Services\RecommendationService;
use Illuminate\Http\Request;

class PublicController extends Controller
{
    /** Beranda: hero, kategori, destinasi unggulan, kuliner & event (SRS 5.3.2 no.1). */
    public function home()
    {
        $categories = Category::withCount(['destinations' => fn ($q) => $q->published()])->orderBy('id')->get();
        $base = fn () => Destination::published()->with(['category', 'images'])->withAvg(['approvedReviews as rating_avg'], 'rating');

        $featured = $base()->whereNotNull('verified_at')->get()
            ->concat($base()->whereHas('approvedReviews')->get())
            ->concat($base()->get())
            ->unique('id')->take(6)->values();

        $kuliner = $base()->whereHas('category', fn ($q) => $q->where('slug', Category::KULINER))->take(4)->get();
        $events = $base()->whereHas('category', fn ($q) => $q->where('slug', Category::EVENT))->take(4)->get();
        $stats = [
            'destinations' => Destination::published()->count(),
            'categories' => $categories->count(),
        ];

        return view('pages.home', compact('categories', 'featured', 'kuliner', 'events', 'stats'));
    }

    /** UC-04 Explore Sanur (komponen Livewire). */
    public function explore()
    {
        return view('pages.explore');
    }

    /** UC-05 Smart Search & Filter (komponen Livewire). */
    public function search()
    {
        return view('pages.search');
    }

    /** UC-06 Lihat Detail Destinasi. */
    public function detail(string $slug)
    {
        $destination = Destination::published()
            ->with(['category', 'images', 'facilities', 'approvedReviews.user'])
            ->where('slug', $slug)
            ->firstOrFail();

        $myPendingReview = auth()->check()
            ? $destination->reviews()->where('user_id', auth()->id())->where('status', 'pending')->latest()->first()
            : null;

        $related = Destination::published()->with(['category', 'images'])
            ->where('category_id', $destination->category_id)
            ->whereKeyNot($destination->id)
            ->inRandomOrder()->take(3)->get();

        return view('pages.detail', compact('destination', 'related', 'myPendingReview'));
    }

    /** UC-07 Rekomendasi Rule-Based. */
    public function recommendation(Request $request, RecommendationService $service)
    {
        $submitted = $request->has('budget');
        $results = collect();

        if ($submitted) {
            $criteria = $request->validate([
                'budget' => ['required', 'numeric', 'min:0'],
                'duration' => ['nullable', 'in:'.implode(',', array_keys(config('desanur.durations')))],
                'zone' => ['nullable', 'in:'.implode(',', array_keys(config('desanur.zones')))],
                'interests' => ['nullable', 'array'],
                'interests.*' => ['in:'.implode(',', array_keys(config('desanur.interests')))],
            ], [
                'budget.required' => 'Budget wajib diisi — kriteria budget bersifat wajib.',
            ]);
            $results = $service->recommend($criteria);
        }

        return view('pages.recommendation', [
            'submitted' => $submitted,
            'results' => $results,
            'interests' => $service->interestOptions(),
            'zones' => config('desanur.zones'),
            'durations' => $service->durationOptions(),
        ]);
    }
}

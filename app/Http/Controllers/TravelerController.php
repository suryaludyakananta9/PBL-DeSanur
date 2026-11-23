<?php

namespace App\Http\Controllers;

use App\Http\Requests\Traveler\StoreItineraryRequest;
use App\Http\Requests\Traveler\StoreReviewRequest;
use App\Http\Requests\Traveler\UpdateItineraryRequest;
use App\Http\Requests\Traveler\UpdateProfileRequest;
use App\Models\Destination;
use App\Models\Favorite;
use App\Models\Itinerary;
use App\Models\Review;
use App\Services\ItineraryService;
use App\Support\ItineraryBadge;
use App\Support\Security\SecurityLog;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/** Fitur Wisatawan: UC-09, UC-10, UC-11 dan Profil. */
class TravelerController extends Controller
{
    public function __construct(private ItineraryService $planner) {}

    // ----------------------------------------------------------- UC-10 Favorit
    public function favorites()
    {
        $favorites = auth()->user()->favorites()
            ->with(['destination.category', 'destination.images'])
            ->latest('created_at')->get()
            ->filter(fn ($f) => $f->destination && $f->destination->status === Destination::STATUS_PUBLISHED);

        return view('pages.favorites', compact('favorites'));
    }

    public function toggleFavorite(Destination $destination)
    {
        $userId = auth()->id();
        $exists = Favorite::where('user_id', $userId)->where('destination_id', $destination->id)->exists();
        // Destinasi draft tidak dapat ditambahkan (tetapi masih dapat dihapus dari favorit).
        abort_if(! $exists && $destination->status !== Destination::STATUS_PUBLISHED, 404);
        DB::transaction(fn () => $exists
            ? Favorite::removeFavorite($userId, $destination->id)
            : Favorite::addFavorite($userId, $destination->id));

        return back()->with('success', $exists ? __('Destinasi dihapus dari favorit.') : __('Destinasi ditambahkan ke favorit.'));
    }

    // ------------------------------------------------------------- UC-11 Review
    public function storeReview(StoreReviewRequest $request, Destination $destination)
    {
        // Review hanya untuk destinasi yang sudah dipublikasikan.
        abort_unless($destination->status === Destination::STATUS_PUBLISHED, 404);
        $data = $request->validated();

        // Satu wisatawan hanya dapat memiliki satu review pending per destinasi (mencegah spam).
        // Kunci atomik mencegah dua kiriman bersamaan lolos pemeriksaan (race_conditions).
        $lock = Cache::lock('review:'.auth()->id().':'.$destination->id, 10);
        if (! $lock->get()) {
            return redirect()->to(route('destination.detail', $destination->slug).'#ulasan')
                ->withErrors(['comment' => __('Review sedang diproses. Tunggu sebentar.')])->withInput();
        }
        try {
            $hasPending = Review::where('user_id', auth()->id())->where('destination_id', $destination->id)
                ->where('status', Review::STATUS_PENDING)->exists();
            if ($hasPending) {
                return redirect()->to(route('destination.detail', $destination->slug).'#ulasan')
                    ->withErrors(['comment' => __('Kamu masih punya review yang menunggu moderasi Admin untuk destinasi ini.')])
                    ->withInput();
            }

            DB::transaction(fn () => Review::createReview(auth()->id(), $destination->id, (int) $data['rating'], $data['comment']));
        } finally {
            $lock->release();
        }

        return redirect()->to(route('destination.detail', $destination->slug).'#ulasan')
            ->with('success', __('Review terkirim dan berstatus pending sampai dimoderasi Admin.'));
    }

    // ---------------------------------------------------------- UC-09 Itinerary
    public function itineraries()
    {
        $user = auth()->user();
        $itineraries = $user->itineraries()
            ->with(['items.destination.images', 'items.destination.category'])
            ->latest()->get();

        // Itinerary yang tersimpan sejak kunjungan terakhir ditandai "Baru", lalu notifikasi di avatar dihapus.
        $seenBefore = ItineraryBadge::seenAt($user);
        ItineraryBadge::markSeen($user);

        return view('pages.itineraries', compact('itineraries', 'seenBefore'));
    }

    public function storeItinerary(StoreItineraryRequest $request)
    {
        $data = $request->validated();
        $draft = session(TripPlannerController::DRAFT);
        if (! $draft || empty($draft['items'])) {
            return redirect()->route('planner.index')->with('planner_error', __('Draft itinerary tidak ditemukan. Susun ulang trip kamu.'));
        }

        // Pastikan semua destinasi di draft masih published sebelum disimpan.
        $ids = collect($draft['items'])->pluck('id')->map(fn ($id) => (int) $id)->unique();
        if (Destination::published()->whereIn('id', $ids)->count() !== $ids->count()) {
            return redirect()->route('planner.index')->with('planner_error', __('Ada destinasi di draft yang sudah tidak tersedia. Susun ulang trip kamu.'));
        }

        // Klik ganda / kiriman bersamaan tidak membuat itinerary ganda (race_conditions).
        $lock = Cache::lock('itinerary-save:'.$request->user()->id, 10);
        if (! $lock->get()) {
            return redirect()->route('planner.result')->with('error', __('Itinerary sedang disimpan. Tunggu sebentar.'));
        }
        try {
            $itinerary = $this->planner->save($request->user(), $data['title'], $draft);
            // Draft dipakai sekali: kiriman ulang form yang sama tidak menyimpan duplikat.
            session()->forget(TripPlannerController::DRAFT);
        } finally {
            $lock->release();
        }

        return redirect()->route('traveler.itinerary.show', $itinerary)->with('success', __('Itinerary berhasil disimpan.'));
    }

    public function showItinerary(Itinerary $itinerary)
    {
        Gate::authorize('view', $itinerary);
        $itinerary->load('items.destination');

        return view('pages.planner-result', [
            'trip' => $this->planner->present($this->planner->draftFromItinerary($itinerary)),
            'mode' => 'saved',
            'itinerary' => $itinerary,
            'openSave' => false,
        ]);
    }

    public function updateItinerary(UpdateItineraryRequest $request, Itinerary $itinerary)
    {
        // Kepemilikan dicek di UpdateItineraryRequest::authorize() (ItineraryPolicy).
        $data = $request->validated();

        DB::transaction(function () use ($itinerary, $data) {
            $itinerary->updateTitle($data['title']);
            if (isset($data['items'])) {
                $this->planner->syncItems($itinerary, $data['items']);
            }
        });

        return back()->with('success', __('Itinerary berhasil diperbarui.'));
    }

    public function deleteItinerary(Itinerary $itinerary)
    {
        Gate::authorize('delete', $itinerary);
        DB::transaction(fn () => $itinerary->delete());

        return redirect()->route('traveler.itineraries')->with('success', __('Itinerary berhasil dihapus.'));
    }

    // ------------------------------------------------------------------ Profil
    public function profile()
    {
        $user = auth()->user()->loadCount(['favorites', 'itineraries', 'reviews']);

        return view('pages.profile', compact('user'));
    }

    public function updateProfile(UpdateProfileRequest $request)
    {
        $user = $request->user();
        $data = $request->validated();
        $oldEmail = $user->email;

        $payload = ['name' => $data['name'], 'email' => $data['email']];
        if (! empty($data['password'])) {
            $payload['password_hash'] = $data['password'];
        }
        $user->updateProfile($payload);

        // Password / email diganti: sesi lain milik akun ini (perangkat lain) diakhiri,
        // dan sesi saat ini mendapat ID baru (authentication: session fixation & pembajakan sesi).
        if (! empty($data['password']) || $data['email'] !== $oldEmail) {
            if (config('session.driver') === 'database') {
                DB::table(config('session.table', 'sessions'))
                    ->where('user_id', $user->id)
                    ->where('id', '!=', $request->session()->getId())
                    ->delete();
            }
            $request->session()->regenerate(true);
            SecurityLog::event('credentials_changed', ['password_changed' => ! empty($data['password']), 'email_changed' => $data['email'] !== $oldEmail], 'info', $request);
        }

        return back()->with('success', __('Profil berhasil diperbarui.'));
    }
}

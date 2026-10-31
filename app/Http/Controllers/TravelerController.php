<?php

namespace App\Http\Controllers;

use App\Models\Destination;
use App\Models\Favorite;
use App\Models\Itinerary;
use App\Models\Review;
use App\Services\ItineraryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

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
        DB::transaction(fn () => $exists
            ? Favorite::removeFavorite($userId, $destination->id)
            : Favorite::addFavorite($userId, $destination->id));

        return back()->with('success', $exists ? 'Destinasi dihapus dari favorit.' : 'Destinasi ditambahkan ke favorit.');
    }

    // ------------------------------------------------------------- UC-11 Review
    public function storeReview(Request $request, Destination $destination)
    {
        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'rating.required' => 'Rating wajib dipilih.',
            'comment.required' => 'Komentar wajib diisi.',
        ]);

        DB::transaction(fn () => Review::createReview(auth()->id(), $destination->id, (int) $data['rating'], $data['comment']));

        return redirect()->to(route('destination.detail', $destination->slug).'#ulasan')
            ->with('success', 'Review terkirim dan berstatus pending sampai dimoderasi Admin.');
    }

    // ---------------------------------------------------------- UC-09 Itinerary
    public function itineraries()
    {
        $itineraries = auth()->user()->itineraries()
            ->with(['items.destination.images', 'items.destination.category'])
            ->latest()->get();

        return view('pages.itineraries', compact('itineraries'));
    }

    public function storeItinerary(Request $request)
    {
        $data = $request->validate(['title' => ['required', 'string', 'max:150']], ['title.required' => 'Judul itinerary wajib diisi.']);
        $draft = session(TripPlannerController::DRAFT);
        if (! $draft || empty($draft['items'])) {
            return redirect()->route('planner.index')->with('planner_error', 'Draft itinerary tidak ditemukan. Susun ulang trip kamu.');
        }

        $itinerary = $this->planner->save($request->user(), $data['title'], $draft);

        return redirect()->route('traveler.itinerary.show', $itinerary)->with('success', 'Itinerary berhasil disimpan.');
    }

    public function showItinerary(Itinerary $itinerary)
    {
        $this->authorizeOwner($itinerary);
        $itinerary->load('items.destination');

        return view('pages.planner-result', [
            'trip' => $this->planner->present($this->planner->draftFromItinerary($itinerary)),
            'mode' => 'saved',
            'itinerary' => $itinerary,
            'openSave' => false,
        ]);
    }

    public function updateItinerary(Request $request, Itinerary $itinerary)
    {
        $this->authorizeOwner($itinerary);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'items' => ['nullable', 'array'],
            'items.*.id' => ['required', 'integer', Rule::exists('destinations', 'id')],
            'items.*.planned_duration' => ['required', 'integer', 'min:15', 'max:600'],
        ], ['title.required' => 'Judul itinerary wajib diisi.']);

        DB::transaction(function () use ($itinerary, $data) {
            $itinerary->updateTitle($data['title']);
            if (isset($data['items'])) {
                $this->planner->syncItems($itinerary, $data['items']);
            }
        });

        return back()->with('success', 'Itinerary berhasil diperbarui.');
    }

    public function deleteItinerary(Itinerary $itinerary)
    {
        $this->authorizeOwner($itinerary);
        $itinerary->delete();

        return redirect()->route('traveler.itineraries')->with('success', 'Itinerary berhasil dihapus.');
    }

    /** Hanya pemilik itinerary yang dapat melihat dan mengelola datanya (UC-09). */
    private function authorizeOwner(Itinerary $itinerary): void
    {
        abort_unless($itinerary->user_id === auth()->id(), 403);
    }

    // ------------------------------------------------------------------ Profil
    public function profile()
    {
        $user = auth()->user()->loadCount(['favorites', 'itineraries', 'reviews']);

        return view('pages.profile', compact('user'));
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'current_password' => ['nullable', 'required_with:password', 'current_password'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ], ['current_password.current_password' => 'Password saat ini salah.']);

        $payload = ['name' => $data['name'], 'email' => $data['email']];
        if (! empty($data['password'])) {
            $payload['password_hash'] = $data['password'];
        }
        $user->updateProfile($payload);

        return back()->with('success', 'Profil berhasil diperbarui.');
    }
}

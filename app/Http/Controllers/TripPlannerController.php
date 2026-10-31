<?php

namespace App\Http\Controllers;

use App\Models\Destination;
use App\Services\ItineraryService;
use App\Services\RecommendationService;
use Illuminate\Http\Request;

/**
 * UC-08 Trip Planner.
 * Draft itinerary disimpan sementara di session (Pengunjung tanpa login),
 * dan dapat disimpan permanen oleh Wisatawan (UC-09).
 */
class TripPlannerController extends Controller
{
    public const PICKS = 'trip_picks';
    public const DRAFT = 'trip_draft';

    public function __construct(private ItineraryService $planner, private RecommendationService $recommendation) {}

    public function index(Request $request)
    {
        $picks = Destination::published()->with(['category', 'images'])
            ->whereIn('id', session(self::PICKS, []))->get()
            ->sortBy(fn ($d) => array_search($d->id, session(self::PICKS, [])))->values();

        $catalog = Destination::published()->with(['category', 'images'])
            ->whereNotNull('latitude')->orderBy('category_id')->orderBy('name')->get();

        return view('pages.planner', [
            'picks' => $picks,
            'catalog' => $catalog,
            'durations' => config('desanur.durations'),
            'zones' => config('desanur.zones'),
            'interests' => $this->recommendation->interestOptions(),
            'transfer' => $this->planner->transferMinutes(),
            'defaultVisit' => (int) config('desanur.planner.default_visit_minutes'),
            'draftExists' => session()->has(self::DRAFT),
        ]);
    }

    public function generate(Request $request)
    {
        $data = $request->validate([
            'duration' => ['required', 'in:'.implode(',', array_keys(config('desanur.durations')))],
            'budget' => ['required', 'numeric', 'min:0'],
            'zone' => ['nullable', 'in:'.implode(',', array_keys(config('desanur.zones')))],
            'interests' => ['nullable', 'array'],
            'interests.*' => ['in:'.implode(',', array_keys(config('desanur.interests')))],
            'start' => ['nullable', 'date_format:H:i'],
            'autofill' => ['nullable', 'boolean'],
            'picks' => ['nullable', 'array'],
            'picks.*' => ['integer', 'exists:destinations,id'],
            'origin_lat' => ['nullable', 'numeric', 'between:-90,90'],
            'origin_lng' => ['nullable', 'numeric', 'between:-180,180'],
        ], [
            'duration.required' => 'Pilih durasi perjalanan (3 jam, 5 jam, atau 1 hari).',
            'budget.required' => 'Budget wajib diisi.',
        ]);

        $picks = $data['picks'] ?? session(self::PICKS, []);
        $origin = isset($data['origin_lat'], $data['origin_lng']) ? ['lat' => (float) $data['origin_lat'], 'lng' => (float) $data['origin_lng']] : null;

        $result = $this->planner->generate([
            'duration' => $data['duration'],
            'budget' => $data['budget'],
            'zone' => $data['zone'] ?? null,
            'interests' => $data['interests'] ?? [],
            'start' => $data['start'] ?? null,
            'autofill' => $request->boolean('autofill', empty($picks)),
        ], $picks, $origin);

        if (! $result['ok']) {
            return back()->withInput()->with('planner_error', $result['message']);
        }

        session([self::PICKS => array_values($picks), self::DRAFT => $result['draft']]);

        return redirect()->route('planner.result');
    }

    public function result(Request $request)
    {
        $draft = session(self::DRAFT);
        if (! $draft) {
            return redirect()->route('planner.index')->with('planner_error', 'Belum ada draft itinerary. Susun trip terlebih dahulu.');
        }

        return view('pages.planner-result', [
            'trip' => $this->planner->present($draft),
            'mode' => 'draft',
            'itinerary' => null,
            'openSave' => $request->boolean('simpan'),
        ]);
    }

    /** Tambah / hapus destinasi dari pilihan trip (dipakai kartu destinasi & halaman detail). */
    public function togglePick(Request $request, Destination $destination)
    {
        abort_unless($destination->status === Destination::STATUS_PUBLISHED, 404);
        $picks = collect(session(self::PICKS, []));
        $added = ! $picks->contains($destination->id);
        $picks = $added ? $picks->push($destination->id) : $picks->reject(fn ($id) => $id === $destination->id);
        session([self::PICKS => $picks->values()->all()]);

        $message = $added ? "{$destination->name} ditambahkan ke Trip Planner." : "{$destination->name} dihapus dari Trip Planner.";
        if ($request->expectsJson()) {
            return response()->json(['added' => $added, 'count' => $picks->count(), 'message' => $message]);
        }

        return back()->with('success', $message);
    }

    public function clearPicks()
    {
        session()->forget(self::PICKS);

        return back()->with('success', 'Pilihan destinasi dikosongkan.');
    }

    public function saveIntent()
    {
        if (auth()->user()->isAdmin()) {
            return redirect()->route('planner.result')->with('error', 'Penyimpanan itinerary khusus akun Wisatawan.');
        }

        return redirect()->route('planner.result', ['simpan' => 1]);
    }
}

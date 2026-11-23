<?php

namespace App\Http\Controllers;

use App\Http\Requests\Public\TripPlannerRequest;
use App\Models\Destination;
use App\Services\ItineraryService;
use App\Services\RecommendationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * UC-08 Trip Planner.
 * Pengunjung dapat membuka form & memilih destinasi, tetapi Generate (dan hasil
 * beserta tombol Google Maps) hanya untuk pengguna yang sudah login.
 * Draft disimpan sementara di session dan dapat disimpan permanen oleh Wisatawan (UC-09).
 */
class TripPlannerController extends Controller
{
    public const PICKS = 'trip_picks';

    public const DRAFT = 'trip_draft';

    public const PENDING = 'trip_pending';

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
            'needsLogin' => ! $request->user(),
        ]);
    }

    /**
     * Generate Trip Planner: WAJIB login.
     * Pengunjung tetap bisa mengisi form & memilih destinasi; saat menekan Generate,
     * kriteria divalidasi lalu disimpan sementara, pengunjung diarahkan ke Login,
     * dan setelah login trip langsung disusun (planner.resume) tanpa mengisi ulang.
     */
    public function generate(TripPlannerRequest $request)
    {
        $data = $request->validated();
        $data['autofill'] = $request->boolean('autofill', empty($data['picks'] ?? session(self::PICKS, [])));

        if (! $request->user()) {
            session([self::PENDING => $data]);
            if (! empty($data['picks'])) {
                session([self::PICKS => array_values(array_unique(array_map('intval', $data['picks'])))]);
            }
            session()->put('url.intended', route('planner.resume'));

            return redirect()->route('login')
                ->with('error', __('Login sebagai Wisatawan terlebih dahulu untuk generate Trip Planner.'));
        }

        return $this->build($data);
    }

    /** Dipanggil otomatis setelah login: menyusun trip dari kriteria yang tersimpan. */
    public function resume()
    {
        $data = session()->pull(self::PENDING);
        if (! is_array($data)) {
            return redirect()->route('planner.index');
        }

        // Data sesi divalidasi ulang dengan aturan yang sama (KNF-01).
        $validator = Validator::make($data, (new TripPlannerRequest)->rules());
        if ($validator->fails()) {
            return redirect()->route('planner.index')->withErrors($validator)->withInput($data);
        }

        return $this->build([...$validator->validated(), 'autofill' => (bool) ($data['autofill'] ?? false)]);
    }

    private function build(array $data)
    {
        // Pilihan dari session juga disaring: hanya destinasi published yang dipakai.
        $picks = array_map('intval', $data['picks'] ?? session(self::PICKS, []));
        $published = Destination::published()->whereIn('id', $picks)->pluck('id')->all();
        $picks = collect($picks)->unique()->intersect($published)->values()->all();
        $origin = isset($data['origin_lat'], $data['origin_lng']) ? ['lat' => (float) $data['origin_lat'], 'lng' => (float) $data['origin_lng']] : null;

        $result = $this->planner->generate([
            'duration' => $data['duration'],
            'budget' => $data['budget'],
            'zone' => $data['zone'] ?? null,
            'interests' => $data['interests'] ?? [],
            'start' => $data['start'] ?? null,
            'autofill' => (bool) ($data['autofill'] ?? empty($picks)),
        ], $picks, $origin);

        if (! $result['ok']) {
            return redirect()->route('planner.index')->withInput($data)->with('planner_error', $result['message']);
        }

        session([self::PICKS => array_values($picks), self::DRAFT => $result['draft']]);

        return redirect()->route('planner.result');
    }

    public function result(Request $request)
    {
        $draft = session(self::DRAFT);
        if (! $draft) {
            return redirect()->route('planner.index')->with('planner_error', __('Belum ada draft itinerary. Susun trip terlebih dahulu.'));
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
        $max = (int) config('desanur.validation.max_picks');
        if ($added && $picks->count() >= $max) {
            $message = __('Maksimal :count destinasi di Trip Planner.', ['count' => $max]);

            return $request->expectsJson()
                ? response()->json(['added' => false, 'count' => $picks->count(), 'message' => $message], 422)
                : back()->with('error', $message);
        }
        $picks = $added ? $picks->push($destination->id) : $picks->reject(fn ($id) => $id === $destination->id);
        session([self::PICKS => $picks->values()->all()]);

        $message = $added
            ? __(':name ditambahkan ke Trip Planner.', ['name' => $destination->display_name])
            : __(':name dihapus dari Trip Planner.', ['name' => $destination->display_name]);
        if ($request->expectsJson()) {
            return response()->json(['added' => $added, 'count' => $picks->count(), 'message' => $message]);
        }

        return back()->with('success', $message);
    }
}

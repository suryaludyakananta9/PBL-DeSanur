<?php

namespace App\Http\Controllers;

use App\Http\Requests\Admin\AdminListRequest;
use App\Http\Requests\Admin\CategoryRequest;
use App\Http\Requests\Admin\DestinationRequest;
use App\Http\Requests\Admin\DestinationStatusRequest;
use App\Http\Requests\Admin\ModerateReviewRequest;
use App\Models\Category;
use App\Models\Destination;
use App\Models\DestinationFacility;
use App\Models\DestinationImage;
use App\Models\Facility;
use App\Models\Favorite;
use App\Models\Itinerary;
use App\Models\Review;
use App\Models\User;
use App\Support\Like;
use App\Support\Security\ImageSanitizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Admin Dashboard: UC-12 Kelola Destinasi, UC-13 Kelola Kategori/Event/Kuliner, UC-14 Moderasi Review. */
class AdminController extends Controller
{
    public function dashboard()
    {
        $stats = [
            'destinations' => Destination::count(),
            'published' => Destination::published()->count(),
            'draft' => Destination::where('status', Destination::STATUS_DRAFT)->count(),
            'unverified' => Destination::where(fn ($q) => $q->whereNull('verified_at')->orWhereNull('source_url'))->count(), // NF-08
            'categories' => Category::count(),
            'pending' => Review::where('status', Review::STATUS_PENDING)->count(),
            'reviews' => Review::count(),
            'wisatawan' => User::where('role', User::ROLE_WISATAWAN)->count(),
            'itineraries' => Itinerary::count(),
            'favorites' => Favorite::count(),
        ];
        $perCategory = Category::withCount(['destinations', 'destinations as published_count' => fn ($q) => $q->published()])->get();
        $pendingReviews = Review::with(['user', 'destination'])->where('status', Review::STATUS_PENDING)->latest()->take(5)->get();
        $recent = Destination::with('category')->latest('updated_at')->take(6)->get();

        return view('admin.dashboard', compact('stats', 'perCategory', 'pendingReviews', 'recent'));
    }

    // =========================================================== UC-12 Destinasi
    public function destinations(AdminListRequest $request)
    {
        $query = Destination::with(['category', 'images']);
        if ($request->validated('q')) {
            $query->whereRaw(Like::sql('name'), [Like::contains($request->validated('q'))]);
        }
        if ($request->validated('status')) {
            $query->where('status', $request->validated('status'));
        }
        if ($request->validated('category')) {
            $query->where('category_id', $request->validated('category'));
        }
        if ($request->validated('verifikasi')) {
            $request->validated('verifikasi') === 'belum'
                ? $query->where(fn ($q) => $q->whereNull('verified_at')->orWhereNull('source_url'))
                : $query->whereNotNull('verified_at')->whereNotNull('source_url');
        }
        $destinations = $query->orderBy('category_id')->orderBy('name')->paginate(15)->withQueryString();

        return view('admin.destinations', [
            'destinations' => $destinations,
            'categories' => Category::orderBy('id')->get(),
            'title' => __('Kelola Destinasi'),
            'scope' => null,
        ]);
    }

    /** UC-13: data Event & Kuliner = destinasi pada kategori Kuliner dan Event dan Aktivitas Lokal. */
    public function eventKuliner(AdminListRequest $request)
    {
        $scopeCategories = Category::whereIn('slug', [Category::KULINER, Category::EVENT])->orderBy('id')->get();
        $query = Destination::with(['category', 'images'])->whereIn('category_id', $scopeCategories->pluck('id'));
        if ($request->validated('q')) {
            $query->whereRaw(Like::sql('name'), [Like::contains($request->validated('q'))]);
        }
        if ($request->validated('category')) {
            $query->where('category_id', $request->validated('category'));
        }
        if ($request->validated('verifikasi')) {
            $request->validated('verifikasi') === 'belum'
                ? $query->where(fn ($q) => $q->whereNull('verified_at')->orWhereNull('source_url'))
                : $query->whereNotNull('verified_at')->whereNotNull('source_url');
        }
        if ($request->validated('status')) {
            $query->where('status', $request->validated('status'));
        }

        return view('admin.destinations', [
            'destinations' => $query->orderBy('category_id')->orderBy('name')->paginate(15)->withQueryString(),
            'categories' => $scopeCategories,
            'title' => __('Kelola Event & Kuliner'),
            'scope' => 'event-kuliner',
        ]);
    }

    public function createDestination(Request $request)
    {
        $category = $request->integer('category');
        $destination = new Destination([
            'status' => Destination::STATUS_DRAFT,
            'category_id' => $category && Category::whereKey($category)->exists() ? $category : null,
        ]);

        return view('admin.destination-form', $this->formData($destination));
    }

    public function storeDestination(DestinationRequest $request)
    {
        $destination = DB::transaction(function () use ($request) {
            $destination = Destination::create($request->destinationFields());
            DestinationFacility::syncFor($destination, $request->validated('facilities') ?? []);
            $this->storeImages($request, $destination);

            return $destination;
        });

        return redirect()->route('admin.destinations.edit', $destination)->with('success', __('Destinasi berhasil ditambahkan.'));
    }

    public function editDestination(Destination $destination)
    {
        $destination->load(['images', 'facilities']);

        return view('admin.destination-form', $this->formData($destination));
    }

    public function updateDestination(DestinationRequest $request, Destination $destination)
    {
        DB::transaction(function () use ($request, $destination) {
            $destination->update($request->destinationFields($destination));
            DestinationFacility::syncFor($destination, $request->validated('facilities') ?? []);
            // Hanya gambar milik destinasi ini yang dapat diubah (whereKey pada relasi).
            foreach ((array) ($request->validated('alt') ?? []) as $imageId => $alt) {
                $destination->images()->whereKey((int) $imageId)->first()?->updateImage([
                    'alt_text' => Str::limit(trim((string) $alt), 150, ''),
                    'sort_order' => (int) ($request->validated('order')[$imageId] ?? 0),
                ]);
            }
            $this->storeImages($request, $destination);
        });

        return back()->with('success', __('Destinasi berhasil diperbarui.'));
    }

    public function updateStatus(DestinationStatusRequest $request, Destination $destination)
    {
        $destination->updateStatus($request->validated('status'));

        return back()->with('success', __('Status ":name" diubah menjadi :status.', [
            'name' => $destination->name,
            'status' => __($destination->status === Destination::STATUS_PUBLISHED ? 'Published' : 'Draft'),
        ]));
    }

    public function deleteDestination(Destination $destination)
    {
        if ($destination->itineraryItems()->exists()) {
            return back()->with('error', __('Destinasi masih dipakai di itinerary wisatawan. Ubah status menjadi draft untuk menyembunyikannya.'));
        }
        DB::transaction(function () use ($destination) {
            foreach ($destination->images as $image) {
                $this->deleteImageFile($image);
            }
            $destination->delete();
        });

        return back()->with('success', __('Destinasi berhasil dihapus.'));
    }

    public function deleteImage(DestinationImage $image)
    {
        $this->deleteImageFile($image);
        $image->delete();

        return back()->with('success', __('Gambar dihapus.'));
    }

    private function formData(Destination $destination): array
    {
        return [
            'destination' => $destination,
            'categories' => Category::orderBy('id')->get(),
            'facilities' => Facility::orderBy('name')->get(),
        ];
    }

    private function storeImages(DestinationRequest $request, Destination $destination): void
    {
        $order = (int) $destination->images()->max('sort_order') + 1;
        foreach ((array) $request->file('images', []) as $file) {
            // Nama acak + jenis dari isi file + gambar dibuat ulang tanpa metadata (ImageSanitizer).
            try {
                $path = ImageSanitizer::store($file, 'destinations');
            } catch (\InvalidArgumentException $e) {
                throw ValidationException::withMessages(['images' => $e->getMessage()]);
            }
            $destination->images()->create(['image_path' => 'storage/'.$path, 'alt_text' => Str::limit($destination->name, 150, ''), 'sort_order' => $order++]);
        }
        // URL sudah divalidasi http/https di DestinationRequest.
        foreach ($request->imageUrls() as $url) {
            $destination->images()->create(['image_path' => $url, 'alt_text' => Str::limit($destination->name, 150, ''), 'sort_order' => $order++]);
        }
    }

    private function deleteImageFile(DestinationImage $image): void
    {
        // path_traversal: hanya file di dalam folder destinations/ yang boleh dihapus.
        $relative = Str::after($image->image_path, 'storage/');
        if (Str::startsWith($image->image_path, 'storage/destinations/') && ! str_contains($relative, '..') && ! str_contains($relative, "\0")) {
            Storage::disk('public')->delete($relative);
        }
    }

    // ============================================================ UC-13 Kategori
    public function categories()
    {
        return view('admin.categories', ['categories' => Category::withCount('destinations')->orderBy('id')->get()]);
    }

    public function storeCategory(CategoryRequest $request)
    {
        Category::create($request->validated());

        return back()->with('success', __('Kategori berhasil ditambahkan.'));
    }

    public function updateCategory(CategoryRequest $request, Category $category)
    {
        $category->updateDetails($request->validated());

        return back()->with('success', __('Kategori berhasil diperbarui.'));
    }

    public function deleteCategory(Category $category)
    {
        if ($category->isOfficial()) {
            return back()->with('error', __('Kategori resmi ":name" tidak dapat dihapus.', ['name' => $category->name]));
        }
        if ($category->destinations()->exists()) {
            return back()->with('error', __('Kategori tidak dapat dihapus karena masih memiliki destinasi.'));
        }
        $category->delete();

        return back()->with('success', __('Kategori berhasil dihapus.'));
    }

    // ========================================================= UC-14 Moderasi
    public function reviews(AdminListRequest $request)
    {
        $status = $request->validated('status') ?? Review::STATUS_PENDING;
        $query = Review::with(['user', 'destination'])->latest();
        if ($status !== 'semua') {
            $query->where('status', $status);
        }

        return view('admin.reviews', [
            'reviews' => $query->paginate(15)->withQueryString(),
            'status' => $status,
            'counts' => Review::select('status', DB::raw('count(*) as total'))->groupBy('status')->pluck('total', 'status'),
        ]);
    }

    public function moderateReview(ModerateReviewRequest $request, Review $review)
    {
        $status = $request->validated('status');
        $review->updateReview($status);

        return back()->with('success', $status === Review::STATUS_APPROVED ? __('Review disetujui dan ditampilkan ke publik.') : __('Review ditolak dan disembunyikan dari publik.'));
    }
}

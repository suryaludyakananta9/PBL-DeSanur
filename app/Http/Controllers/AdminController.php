<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Destination;
use App\Models\DestinationFacility;
use App\Models\DestinationImage;
use App\Models\Facility;
use App\Models\Favorite;
use App\Models\Itinerary;
use App\Models\Review;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Admin Dashboard: UC-12 Kelola Destinasi, UC-13 Kelola Kategori/Event/Kuliner, UC-14 Moderasi Review. */
class AdminController extends Controller
{
    public function dashboard()
    {
        $stats = [
            'destinations' => Destination::count(),
            'published' => Destination::published()->count(),
            'draft' => Destination::where('status', Destination::STATUS_DRAFT)->count(),
            'unverified' => Destination::whereNull('verified_at')->count(),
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
    public function destinations(Request $request)
    {
        $query = Destination::with(['category', 'images']);
        if ($request->filled('q')) {
            $query->where('name', 'like', '%'.$request->q.'%');
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('category')) {
            $query->where('category_id', $request->category);
        }
        $destinations = $query->orderBy('category_id')->orderBy('name')->paginate(15)->withQueryString();

        return view('admin.destinations', [
            'destinations' => $destinations,
            'categories' => Category::orderBy('id')->get(),
            'title' => 'Kelola Destinasi',
            'scope' => null,
        ]);
    }

    /** UC-13: data Event & Kuliner = destinasi pada kategori Kuliner dan Event dan Aktivitas Lokal. */
    public function eventKuliner(Request $request)
    {
        $scopeCategories = Category::whereIn('slug', [Category::KULINER, Category::EVENT])->orderBy('id')->get();
        $query = Destination::with(['category', 'images'])->whereIn('category_id', $scopeCategories->pluck('id'));
        if ($request->filled('q')) {
            $query->where('name', 'like', '%'.$request->q.'%');
        }
        if ($request->filled('category')) {
            $query->where('category_id', $request->category);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        return view('admin.destinations', [
            'destinations' => $query->orderBy('category_id')->orderBy('name')->paginate(15)->withQueryString(),
            'categories' => $scopeCategories,
            'title' => 'Kelola Event & Kuliner',
            'scope' => 'event-kuliner',
        ]);
    }

    public function createDestination(Request $request)
    {
        $destination = new Destination([
            'status' => Destination::STATUS_DRAFT,
            'category_id' => $request->integer('category') ?: null,
        ]);

        return view('admin.destination-form', $this->formData($destination));
    }

    public function storeDestination(Request $request)
    {
        $data = $this->validateDestination($request);

        $destination = DB::transaction(function () use ($request, $data) {
            $destination = Destination::create($data['fields']);
            DestinationFacility::syncFor($destination, $data['facilities']);
            $this->storeImages($request, $destination);

            return $destination;
        });

        return redirect()->route('admin.destinations.edit', $destination)->with('success', 'Destinasi berhasil ditambahkan.');
    }

    public function editDestination(Destination $destination)
    {
        $destination->load(['images', 'facilities']);

        return view('admin.destination-form', $this->formData($destination));
    }

    public function updateDestination(Request $request, Destination $destination)
    {
        $data = $this->validateDestination($request, $destination);

        DB::transaction(function () use ($request, $destination, $data) {
            $destination->update($data['fields']);
            DestinationFacility::syncFor($destination, $data['facilities']);
            foreach ((array) $request->input('alt', []) as $imageId => $alt) {
                $destination->images()->whereKey($imageId)->first()?->updateImage([
                    'alt_text' => Str::limit((string) $alt, 150, ''),
                    'sort_order' => (int) $request->input("order.$imageId", 0),
                ]);
            }
            $this->storeImages($request, $destination);
        });

        return back()->with('success', 'Destinasi berhasil diperbarui.');
    }

    public function updateStatus(Request $request, Destination $destination)
    {
        $request->validate(['status' => ['required', Rule::in([Destination::STATUS_PUBLISHED, Destination::STATUS_DRAFT])]]);
        $destination->updateStatus($request->status);

        return back()->with('success', "Status \"{$destination->name}\" diubah menjadi {$request->status}.");
    }

    public function deleteDestination(Destination $destination)
    {
        if ($destination->itineraryItems()->exists()) {
            return back()->with('error', 'Destinasi masih dipakai di itinerary wisatawan. Ubah status menjadi draft untuk menyembunyikannya.');
        }
        DB::transaction(function () use ($destination) {
            foreach ($destination->images as $image) {
                $this->deleteImageFile($image);
            }
            $destination->delete();
        });

        return back()->with('success', 'Destinasi berhasil dihapus.');
    }

    public function deleteImage(DestinationImage $image)
    {
        $this->deleteImageFile($image);
        $image->delete();

        return back()->with('success', 'Gambar dihapus.');
    }

    private function formData(Destination $destination): array
    {
        return [
            'destination' => $destination,
            'categories' => Category::orderBy('id')->get(),
            'facilities' => Facility::orderBy('name')->get(),
        ];
    }

    private function validateDestination(Request $request, ?Destination $destination = null): array
    {
        $request->merge(['slug' => Str::slug($request->input('slug') ?: $request->input('name'))]);

        $v = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['required', 'string', 'max:150', Rule::unique('destinations', 'slug')->ignore($destination?->id)],
            'description' => ['nullable', 'string'],
            'address' => ['nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'price_min' => ['nullable', 'numeric', 'min:0'],
            'price_max' => ['nullable', 'numeric', 'min:0', 'gte:price_min'],
            'opening_hours' => ['nullable', 'string', 'max:100'],
            'estimated_visit_minutes' => ['nullable', 'integer', 'min:5', 'max:600'],
            'status' => ['required', Rule::in([Destination::STATUS_PUBLISHED, Destination::STATUS_DRAFT])],
            'source_url' => ['nullable', 'url', 'max:255'],
            'verified' => ['nullable', 'boolean'],
            'facilities' => ['nullable', 'array'],
            'facilities.*' => ['exists:facilities,id'],
            'images' => ['nullable', 'array', 'max:8'],
            'images.*' => ['image', 'max:3072'],
            'image_urls' => ['nullable', 'string'],
        ], [
            'price_max.gte' => 'Harga maksimum harus lebih besar atau sama dengan harga minimum.',
        ]);

        $fields = collect($v)->only([
            'category_id', 'name', 'slug', 'description', 'address', 'latitude', 'longitude', 'price_min',
            'price_max', 'opening_hours', 'estimated_visit_minutes', 'status', 'source_url',
        ])->all();

        // KNF-07: tanggal verifikasi diisi saat admin menandai data terverifikasi.
        $verified = $request->boolean('verified');
        $fields['verified_at'] = $verified ? ($destination?->verified_at ?? now()) : null;

        return ['fields' => $fields, 'facilities' => $v['facilities'] ?? []];
    }

    private function storeImages(Request $request, Destination $destination): void
    {
        $order = (int) $destination->images()->max('sort_order') + 1;
        foreach ((array) $request->file('images', []) as $file) {
            $path = $file->store('destinations', 'public');
            $destination->images()->create(['image_path' => 'storage/'.$path, 'alt_text' => Str::limit($destination->name, 150, ''), 'sort_order' => $order++]);
        }
        foreach (preg_split('/\s+/', (string) $request->input('image_urls'), -1, PREG_SPLIT_NO_EMPTY) as $url) {
            if (filter_var($url, FILTER_VALIDATE_URL) && strlen($url) <= 255) {
                $destination->images()->create(['image_path' => $url, 'alt_text' => Str::limit($destination->name, 150, ''), 'sort_order' => $order++]);
            }
        }
    }

    private function deleteImageFile(DestinationImage $image): void
    {
        if (Str::startsWith($image->image_path, 'storage/')) {
            Storage::disk('public')->delete(Str::after($image->image_path, 'storage/'));
        }
    }

    // ============================================================ UC-13 Kategori
    public function categories()
    {
        return view('admin.categories', ['categories' => Category::withCount('destinations')->orderBy('id')->get()]);
    }

    public function storeCategory(Request $request)
    {
        $request->merge(['slug' => Str::slug($request->input('slug') ?: $request->input('name'))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['required', 'string', 'max:100', 'unique:categories,slug'],
            'description' => ['nullable', 'string'],
        ]);
        Category::create($data);

        return back()->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function updateCategory(Request $request, Category $category)
    {
        $request->merge(['slug' => Str::slug($request->input('slug') ?: $request->input('name'))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['required', 'string', 'max:100', Rule::unique('categories', 'slug')->ignore($category->id)],
            'description' => ['nullable', 'string'],
        ]);
        $category->updateDetails($data);

        return back()->with('success', 'Kategori berhasil diperbarui.');
    }

    public function deleteCategory(Category $category)
    {
        if ($category->destinations()->exists()) {
            return back()->with('error', 'Kategori tidak dapat dihapus karena masih memiliki destinasi.');
        }
        $category->delete();

        return back()->with('success', 'Kategori berhasil dihapus.');
    }

    // ========================================================= UC-14 Moderasi
    public function reviews(Request $request)
    {
        $status = $request->input('status', Review::STATUS_PENDING);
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

    public function moderateReview(Request $request, Review $review)
    {
        $request->validate(['status' => ['required', Rule::in([Review::STATUS_APPROVED, Review::STATUS_REJECTED])]]);
        $review->updateReview($request->status);

        return back()->with('success', $request->status === Review::STATUS_APPROVED ? 'Review disetujui dan ditampilkan ke publik.' : 'Review ditolak dan disembunyikan dari publik.');
    }
}

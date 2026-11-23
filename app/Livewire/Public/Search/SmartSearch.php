<?php

namespace App\Livewire\Public\Search;

use App\Models\Category;
use App\Models\Destination;
use App\Services\RecommendationService;
use App\Support\Content;
use App\Support\Like;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** UC-05 Smart Search & Filter: kata kunci, kategori, rentang harga, dan minat. */
class SmartSearch extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $q = '';

    #[Url(as: 'kategori', except: '')]
    public string $category = '';

    #[Url(as: 'harga_min', except: '')]
    public string $priceMin = '';

    #[Url(as: 'harga_max', except: '')]
    public string $priceMax = '';

    #[Url(as: 'minat', except: [])]
    public array $interests = [];

    #[Url(as: 'urut', except: 'relevan')]
    public string $sort = 'relevan';

    public function updated($property): void
    {
        $this->resetPage();
    }

    public function toggleInterest(string $key): void
    {
        if (! array_key_exists($key, config('desanur.interests'))) {
            return;
        }
        $this->interests = in_array($key, $this->interests, true)
            ? array_values(array_diff($this->interests, [$key]))
            : [...$this->interests, $key];
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['q', 'category', 'priceMin', 'priceMax', 'interests', 'sort']);
        $this->resetPage();
    }

    /** Validasi sisi server untuk seluruh filter (KNF-01, SC-03, SC-04). */
    protected function filterRules(): array
    {
        $max = config('desanur.validation.price_max');

        return [
            'q' => ['nullable', 'string', 'max:'.config('desanur.validation.search_max_length')],
            'priceMin' => ['nullable', 'numeric', 'min:0', 'max:'.$max],
            'priceMax' => ['nullable', 'numeric', 'min:0', 'max:'.$max, ...($this->priceMin !== '' && is_numeric($this->priceMin) ? ['gte:priceMin'] : [])],
        ];
    }

    protected function filterMessages(): array
    {
        return [
            'q.max' => __('Kata kunci maksimal :max karakter.'),
            'priceMin.numeric' => __('Harga minimum harus berupa angka.'),
            'priceMax.numeric' => __('Harga maksimum harus berupa angka.'),
            'priceMin.min' => __('Harga minimum tidak boleh negatif.'),
            'priceMax.min' => __('Harga maksimum tidak boleh negatif.'),
            'priceMax.gte' => __('Harga maksimum harus lebih besar atau sama dengan harga minimum.'),
        ];
    }

    /**
     * Nilai pilihan (kategori, minat, urutan) yang tidak terdaftar - misalnya hasil mengubah URL -
     * dikembalikan ke nilai bawaan agar tidak pernah dipakai dalam query.
     */
    private function sanitizeFilters(): void
    {
        if ($this->category !== '' && ! Category::where('slug', $this->category)->exists()) {
            $this->category = '';
        }
        $this->interests = array_values(array_intersect(array_unique(array_map('strval', $this->interests)), array_keys(config('desanur.interests'))));
        if (! in_array($this->sort, ['relevan', 'termurah', 'termahal', 'nama'], true)) {
            $this->sort = 'relevan';
        }
        $this->q = trim($this->q);
    }

    public function render(RecommendationService $service)
    {
        $this->sanitizeFilters();

        // Validasi tanpa menghentikan halaman: filter yang tidak valid diberi pesan dan diabaikan dalam query.
        $this->resetErrorBag();
        $validator = Validator::make(
            ['q' => $this->q, 'priceMin' => $this->priceMin, 'priceMax' => $this->priceMax],
            $this->filterRules(), $this->filterMessages(), ['q' => __('kata kunci'), 'priceMin' => __('harga minimum'), 'priceMax' => __('harga maksimum')]
        );
        $invalid = array_keys($validator->errors()->messages());
        foreach ($validator->errors()->messages() as $field => $messages) {
            $this->addError($field, $messages[0]);
        }
        $keyword = in_array('q', $invalid, true) ? '' : $this->q;
        $priceMin = in_array('priceMin', $invalid, true) ? '' : $this->priceMin;
        $priceMax = in_array('priceMax', $invalid, true) ? '' : $this->priceMax;

        $query = Destination::published()->with(['category', 'images'])->withAvg(['approvedReviews as rating_avg'], 'rating');

        // Query memakai parameter binding Eloquent sehingga input seperti ' OR 1=1 -- aman (SC-04).
        if ($keyword !== '') {
            $term = Like::contains($keyword); // % dan _ dari pengguna dianggap huruf biasa
            // Bahasa Inggris: kata kunci juga dicocokkan dengan nama/deskripsi Inggris (lang/en/content.php).
            $translated = Content::matchingKeys('destinations', $keyword);
            $query->where(fn ($w) => $w->whereRaw(Like::sql('name'), [$term])->orWhereRaw(Like::sql('description'), [$term])->orWhereRaw(Like::sql('address'), [$term])
                ->when($translated, fn ($q) => $q->orWhereIn('slug', $translated)));
        }
        if ($this->category !== '') {
            $query->whereHas('category', fn ($c) => $c->where('slug', $this->category));
        }
        // Filter harga hanya untuk destinasi yang memiliki data harga.
        if ($priceMin !== '') {
            $query->whereNotNull('price_min')->where(fn ($w) => $w->where('price_max', '>=', (float) $priceMin)->orWhere('price_min', '>=', (float) $priceMin));
        }
        if ($priceMax !== '') {
            $query->whereNotNull('price_min')->where('price_min', '<=', (float) $priceMax);
        }
        if ($this->interests) {
            $service->applyInterestFilter($query, $this->interests);
        }

        match ($this->sort) {
            'termurah' => $query->orderByRaw('price_min is null')->orderBy('price_min'),
            'termahal' => $query->orderByDesc('price_max'),
            'nama' => $query->orderBy('name'),
            default => $query->orderBy('category_id')->orderBy('name'),
        };

        return view('livewire.public.smart-search', [
            'destinations' => $query->paginate(12),
            'categories' => Category::orderBy('id')->get(),
            'interestOptions' => $service->interestOptions(),
            'hasFilter' => $this->q !== '' || $this->category !== '' || $this->priceMin !== '' || $this->priceMax !== '' || $this->interests,
        ]);
    }
}

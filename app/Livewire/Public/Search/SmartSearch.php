<?php

namespace App\Livewire\Public\Search;

use App\Models\Category;
use App\Models\Destination;
use App\Services\RecommendationService;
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

    public function render(RecommendationService $service)
    {
        $this->validate([
            'priceMin' => ['nullable', 'numeric', 'min:0'],
            'priceMax' => ['nullable', 'numeric', 'min:0'],
        ]);

        $query = Destination::published()->with(['category', 'images'])->withAvg(['approvedReviews as rating_avg'], 'rating');

        if (trim($this->q) !== '') {
            $term = '%'.trim($this->q).'%';
            $query->where(fn ($w) => $w->where('name', 'like', $term)->orWhere('description', 'like', $term)->orWhere('address', 'like', $term));
        }
        if ($this->category !== '') {
            $query->whereHas('category', fn ($c) => $c->where('slug', $this->category));
        }
        // Filter harga hanya untuk destinasi yang memiliki data harga.
        if ($this->priceMin !== '') {
            $query->whereNotNull('price_min')->where(fn ($w) => $w->where('price_max', '>=', (float) $this->priceMin)->orWhere('price_min', '>=', (float) $this->priceMin));
        }
        if ($this->priceMax !== '') {
            $query->whereNotNull('price_min')->where('price_min', '<=', (float) $this->priceMax);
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

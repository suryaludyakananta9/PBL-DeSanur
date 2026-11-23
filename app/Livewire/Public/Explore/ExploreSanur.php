<?php

namespace App\Livewire\Public\Explore;

use App\Models\Category;
use App\Models\Destination;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** UC-04 Explore Sanur: daftar destinasi published berdasarkan kategori. */
class ExploreSanur extends Component
{
    use WithPagination;

    #[Url(as: 'kategori', except: '')]
    public string $category = '';

    public function selectCategory(string $slug): void
    {
        $this->category = $this->category === $slug ? '' : $slug;
        $this->resetPage();
    }

    public function render()
    {
        $categories = Category::withCount(['destinations' => fn ($q) => $q->published()])->orderBy('id')->get();
        $active = $categories->firstWhere('slug', $this->category);

        $destinations = Destination::published()
            ->with(['category', 'images'])
            ->withAvg(['approvedReviews as rating_avg'], 'rating')
            ->when($active, fn ($q) => $q->where('category_id', $active->id))
            ->orderBy('category_id')->orderBy('name')
            ->paginate(12);

        return view('livewire.public.explore-sanur', compact('categories', 'active', 'destinations'));
    }
}

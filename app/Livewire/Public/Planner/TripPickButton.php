<?php

namespace App\Livewire\Public\Planner;

use App\Http\Controllers\TripPlannerController;
use App\Models\Destination;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Menambah / menghapus destinasi ke pilihan Trip Planner (draft sementara di session). */
class TripPickButton extends Component
{
    #[Locked]
    public int $destinationId;

    #[Locked]
    public string $variant = 'pill';

    #[Locked]
    public bool $picked = false;

    public function mount(int $destinationId, string $variant = 'pill'): void
    {
        $this->destinationId = $destinationId;
        $this->variant = $variant;
        $this->picked = in_array($destinationId, session(TripPlannerController::PICKS, []), true);
    }

    public function toggle(): void
    {
        $picks = collect(session(TripPlannerController::PICKS, []));
        $adding = ! $picks->contains($this->destinationId);

        // Hanya destinasi published; jumlah pilihan dibatasi.
        if ($adding && ! Destination::published()->whereKey($this->destinationId)->exists()) {
            $this->dispatch('toast', message: __('Destinasi tidak tersedia.'));

            return;
        }
        $max = (int) config('desanur.validation.max_picks');
        if ($adding && $picks->count() >= $max) {
            $this->dispatch('toast', message: __('Maksimal :count destinasi di Trip Planner.', ['count' => $max]));

            return;
        }

        $this->picked = $adding;
        $picks = $this->picked ? $picks->push($this->destinationId) : $picks->reject(fn ($id) => $id === $this->destinationId);
        session([TripPlannerController::PICKS => $picks->values()->all()]);

        $this->dispatch('trip-picks-updated', count: $picks->count());
        $this->dispatch('toast', message: $this->picked ? __('Ditambahkan ke Trip Planner.') : __('Dihapus dari Trip Planner.'));
    }

    public function render()
    {
        return view('livewire.public.trip-pick-button');
    }
}

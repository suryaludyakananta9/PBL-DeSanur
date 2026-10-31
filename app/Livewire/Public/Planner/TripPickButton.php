<?php

namespace App\Livewire\Public\Planner;

use App\Http\Controllers\TripPlannerController;
use Livewire\Component;

/** Menambah / menghapus destinasi ke pilihan Trip Planner (draft sementara di session). */
class TripPickButton extends Component
{
    public int $destinationId;

    public string $variant = 'pill';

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
        $this->picked = ! $picks->contains($this->destinationId);
        $picks = $this->picked ? $picks->push($this->destinationId) : $picks->reject(fn ($id) => $id === $this->destinationId);
        session([TripPlannerController::PICKS => $picks->values()->all()]);

        $this->dispatch('trip-picks-updated', count: $picks->count());
        $this->dispatch('toast', message: $this->picked ? 'Ditambahkan ke Trip Planner.' : 'Dihapus dari Trip Planner.');
    }

    public function render()
    {
        return view('livewire.public.trip-pick-button');
    }
}

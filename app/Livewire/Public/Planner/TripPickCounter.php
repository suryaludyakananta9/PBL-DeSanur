<?php

namespace App\Livewire\Public\Planner;

use App\Http\Controllers\TripPlannerController;
use Livewire\Attributes\On;
use Livewire\Component;

/** Penanda jumlah destinasi pilihan Trip Planner (melayang di pojok layar). */
class TripPickCounter extends Component
{
    public int $count = 0;

    public function mount(): void
    {
        $this->count = count(session(TripPlannerController::PICKS, []));
    }

    #[On('trip-picks-updated')]
    public function refreshCount(int $count): void
    {
        $this->count = $count;
    }

    public function render()
    {
        return view('livewire.public.trip-pick-counter');
    }
}

<?php

namespace App\Livewire\Traveler\Favorite;

use App\Models\Favorite;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

/** UC-10 Kelola Favorit: cek status lalu tambah / hapus, ikon diperbarui. */
class FavoriteButton extends Component
{
    public int $destinationId;

    public bool $isFavorite = false;

    public string $variant = 'icon';

    public function mount(int $destinationId, string $variant = 'icon'): void
    {
        $this->destinationId = $destinationId;
        $this->variant = $variant;
        $this->isFavorite = auth()->check()
            && Favorite::where('user_id', auth()->id())->where('destination_id', $destinationId)->exists();
    }

    public function toggle()
    {
        if (! auth()->check()) {
            session()->put('url.intended', url()->previous());

            return $this->redirectRoute('login');
        }
        if (! auth()->user()->isWisatawan()) {
            $this->dispatch('toast', message: 'Favorit khusus akun Wisatawan.');

            return null;
        }

        $userId = auth()->id();
        DB::transaction(function () use ($userId) {
            $exists = Favorite::where('user_id', $userId)->where('destination_id', $this->destinationId)->exists();
            $exists ? Favorite::removeFavorite($userId, $this->destinationId) : Favorite::addFavorite($userId, $this->destinationId);
            $this->isFavorite = ! $exists;
        });

        $this->dispatch('toast', message: $this->isFavorite ? 'Ditambahkan ke favorit.' : 'Dihapus dari favorit.');
        $this->dispatch('favorites-updated');

        return null;
    }

    public function render()
    {
        return view('livewire.traveler.favorite-button');
    }
}

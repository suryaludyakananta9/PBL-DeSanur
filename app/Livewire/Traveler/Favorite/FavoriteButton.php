<?php

namespace App\Livewire\Traveler\Favorite;

use App\Models\Destination;
use App\Models\Favorite;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** UC-10 Kelola Favorit: cek status lalu tambah / hapus, ikon diperbarui. */
class FavoriteButton extends Component
{
    /** #[Locked]: nilai tidak dapat diubah dari browser (mencegah manipulasi ID destinasi). */
    #[Locked]
    public int $destinationId;

    #[Locked]
    public bool $isFavorite = false;

    #[Locked]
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
            // Kembali ke halaman asal setelah login (hanya URL di situs ini, bukan situs luar).
            $previous = url()->previous();
            $sameSite = parse_url($previous, PHP_URL_HOST) === request()->getHost();
            session()->put('url.intended', $sameSite ? $previous : route('home'));

            return $this->redirectRoute('login');
        }
        if (! auth()->user()->isWisatawan()) {
            $this->dispatch('toast', message: __('Favorit khusus akun Wisatawan.'));

            return null;
        }

        $userId = auth()->id();
        $key = 'favorite:'.$userId;
        if (RateLimiter::tooManyAttempts($key, (int) config('desanur.rate_limits.personal'))) {
            $this->dispatch('toast', message: __('Terlalu banyak permintaan. Coba lagi sebentar lagi.'));

            return null;
        }
        RateLimiter::hit($key, 60);

        $exists = Favorite::where('user_id', $userId)->where('destination_id', $this->destinationId)->exists();
        // Destinasi harus ada dan published untuk ditambahkan (menghapus tetap boleh).
        if (! $exists && ! Destination::published()->whereKey($this->destinationId)->exists()) {
            $this->dispatch('toast', message: __('Destinasi tidak tersedia.'));

            return null;
        }

        DB::transaction(function () use ($userId, $exists) {
            $exists ? Favorite::removeFavorite($userId, $this->destinationId) : Favorite::addFavorite($userId, $this->destinationId);
            $this->isFavorite = ! $exists;
        });

        $this->dispatch('toast', message: $this->isFavorite ? __('Ditambahkan ke favorit.') : __('Dihapus dari favorit.'));
        $this->dispatch('favorites-updated');

        return null;
    }

    public function render()
    {
        return view('livewire.traveler.favorite-button');
    }
}

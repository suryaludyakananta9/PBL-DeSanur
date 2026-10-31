<span>
@if (! auth()->user()?->isWisatawan())
    {{-- Tombol Favorit hanya muncul setelah login sebagai Wisatawan (SRS 5.3.2) --}}
@elseif ($variant === 'icon')
    <button type="button" wire:click="toggle" @class(['icon-btn fav', 'is-on' => $isFavorite]) title="{{ $isFavorite ? 'Hapus dari favorit' : 'Simpan ke favorit' }}" aria-pressed="{{ $isFavorite ? 'true' : 'false' }}">
        <x-icon name="heart"/>
    </button>
@else
    <button type="button" wire:click="toggle" @class(['pick-pill', 'light' => $variant === 'light', 'is-on' => $isFavorite]) aria-pressed="{{ $isFavorite ? 'true' : 'false' }}">
        <x-icon name="heart"/>
        <span>{{ $isFavorite ? 'Tersimpan di Favorit' : 'Simpan ke Favorit' }}</span>
    </button>
@endif
</span>

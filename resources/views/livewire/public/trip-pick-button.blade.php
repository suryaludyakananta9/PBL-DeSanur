<span>
@if ($variant === 'icon')
    <button type="button" wire:click="toggle" @class(['icon-btn', 'is-on' => $picked]) title="{{ $picked ? 'Hapus dari Trip Planner' : 'Tambah ke Trip Planner' }}" aria-pressed="{{ $picked ? 'true' : 'false' }}">
        <x-icon :name="$picked ? 'check' : 'plus'"/>
    </button>
@else
    <button type="button" wire:click="toggle" @class(['pick-pill', 'light' => $variant === 'light', 'is-on' => $picked]) aria-pressed="{{ $picked ? 'true' : 'false' }}">
        <x-icon :name="$picked ? 'check' : 'route'"/>
        <span>{{ $picked ? 'Ada di Trip Planner' : 'Tambah ke Trip' }}</span>
    </button>
@endif
</span>

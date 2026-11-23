<span>
@if ($variant === 'icon')
    <button type="button" wire:click="toggle" @class(['icon-btn', 'is-on' => $picked]) title="{{ $picked ? __('Hapus dari Trip Planner') : __('Tambah ke Trip Planner') }}" aria-pressed="{{ $picked ? 'true' : 'false' }}">
        <x-icon :name="$picked ? 'check' : 'plus'"/>
    </button>
@else
    <button type="button" wire:click="toggle" @class(['pick-pill', 'light' => $variant === 'light', 'is-on' => $picked]) aria-pressed="{{ $picked ? 'true' : 'false' }}">
        <x-icon :name="$picked ? 'check' : 'route'"/>
        <span>{{ $picked ? __('Ada di Trip Planner') : __('Tambah ke Trip') }}</span>
    </button>
@endif
</span>

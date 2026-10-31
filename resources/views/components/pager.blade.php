@props(['paginator', 'livewire' => false])
@if ($paginator->hasPages())
    <nav class="pager" aria-label="Halaman">
        @if ($livewire)
            <button type="button" wire:click="previousPage" @disabled($paginator->onFirstPage()) @class(['is-disabled' => $paginator->onFirstPage()])><x-icon name="arrow-left"/></button>
            @foreach (range(1, $paginator->lastPage()) as $p)
                <button type="button" wire:click="gotoPage({{ $p }})" @class(['is-current' => $p === $paginator->currentPage()])>{{ $p }}</button>
            @endforeach
            <button type="button" wire:click="nextPage" @disabled(! $paginator->hasMorePages()) @class(['is-disabled' => ! $paginator->hasMorePages()])><x-icon name="arrow"/></button>
        @else
            <a href="{{ $paginator->previousPageUrl() ?? '#' }}" @class(['is-disabled' => $paginator->onFirstPage()])><x-icon name="arrow-left"/></a>
            @foreach (range(1, $paginator->lastPage()) as $p)
                <a href="{{ $paginator->url($p) }}" @class(['is-current' => $p === $paginator->currentPage()])>{{ $p }}</a>
            @endforeach
            <a href="{{ $paginator->nextPageUrl() ?? '#' }}" @class(['is-disabled' => ! $paginator->hasMorePages()])><x-icon name="arrow"/></a>
        @endif
    </nav>
@endif

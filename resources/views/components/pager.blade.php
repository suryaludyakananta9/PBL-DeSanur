@props(['paginator', 'livewire' => false])
@if ($paginator->hasPages())
    <nav class="pager" aria-label="{{ __('Halaman') }}">
        @if ($livewire)
            <button type="button" aria-label="{{ __('Sebelumnya') }}" wire:click="previousPage" @disabled($paginator->onFirstPage()) @class(['is-disabled' => $paginator->onFirstPage()])><x-icon name="arrow-left"/></button>
            @foreach (range(1, $paginator->lastPage()) as $p)
                <button type="button" wire:click="gotoPage({{ $p }})" @class(['is-current' => $p === $paginator->currentPage()]) @if ($p === $paginator->currentPage()) aria-current="page" @endif>{{ $p }}</button>
            @endforeach
            <button type="button" aria-label="{{ __('Berikutnya') }}" wire:click="nextPage" @disabled(! $paginator->hasMorePages()) @class(['is-disabled' => ! $paginator->hasMorePages()])><x-icon name="arrow"/></button>
        @else
            @if ($paginator->onFirstPage())
                <span class="is-disabled" aria-disabled="true" aria-label="{{ __('Sebelumnya') }}"><x-icon name="arrow-left"/></span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="{{ __('Sebelumnya') }}"><x-icon name="arrow-left"/></a>
            @endif
            @foreach (range(1, $paginator->lastPage()) as $p)
                <a href="{{ $paginator->url($p) }}" @class(['is-current' => $p === $paginator->currentPage()]) @if ($p === $paginator->currentPage()) aria-current="page" @endif>{{ $p }}</a>
            @endforeach
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="{{ __('Berikutnya') }}"><x-icon name="arrow"/></a>
            @else
                <span class="is-disabled" aria-disabled="true" aria-label="{{ __('Berikutnya') }}"><x-icon name="arrow"/></span>
            @endif
        @endif
    </nav>
@endif

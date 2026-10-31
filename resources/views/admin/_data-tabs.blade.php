{{-- UC-13 (Activity Diagram): sistem menampilkan pilihan jenis data — Kategori, Event, Kuliner --}}
@php
    $eventCat = \App\Models\Category::where('slug', \App\Models\Category::EVENT)->first();
    $kulinerCat = \App\Models\Category::where('slug', \App\Models\Category::KULINER)->first();
    $current = request()->routeIs('admin.categories') ? 'kategori' : ((string) request('category') === (string) $eventCat?->id ? 'event' : ((string) request('category') === (string) $kulinerCat?->id ? 'kuliner' : 'semua'));
@endphp
<div class="tabs-line" aria-label="Jenis data">
    <a href="{{ route('admin.categories') }}" @class(['active' => $current === 'kategori'])><x-icon name="layers"/> Kategori</a>
    @if ($eventCat)<a href="{{ route('admin.event-kuliner', ['category' => $eventCat->id]) }}" @class(['active' => $current === 'event'])><x-icon name="kite"/> Event</a>@endif
    @if ($kulinerCat)<a href="{{ route('admin.event-kuliner', ['category' => $kulinerCat->id]) }}" @class(['active' => $current === 'kuliner'])><x-icon name="bowl"/> Kuliner</a>@endif
    @if (! request()->routeIs('admin.categories'))<a href="{{ route('admin.event-kuliner') }}" @class(['active' => $current === 'semua'])>Event &amp; Kuliner</a>@endif
</div>

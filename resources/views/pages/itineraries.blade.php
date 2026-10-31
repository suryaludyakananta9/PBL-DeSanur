@extends('layouts.app')
@section('title', 'Itinerary Saya')
@section('tone', 'dark')
@section('content')
<x-page-hero :image="config('desanur.page_images.itineraries')" eyebrow="ITINERARY SAYA" title="PERJALANAN" tagline="Rencana yang sudah kamu simpan" :short="true" :cue="false"/>
<section class="section">
    <div class="wrap">
        @if ($itineraries->isEmpty())
            <div class="empty">
                <x-ornament/>
                <h3>Belum ada itinerary tersimpan</h3>
                <p>Buat rencana di Trip Planner lalu tekan “Simpan Itinerary”.</p>
                <a class="btn btn-dark" href="{{ route('planner.index') }}">Mulai Buat Trip</a>
            </div>
        @else
            <div class="split-head">
                <h2 class="display display-md" style="margin:0">{{ $itineraries->count() }} itinerary</h2>
                <a class="btn btn-dark" href="{{ route('planner.index') }}"><x-icon name="plus"/> Itinerary baru</a>
            </div>
            <div class="itin-grid">
                @foreach ($itineraries as $it)
                    <article class="itin-card reveal">
                        <div class="strip">
                            @foreach ($it->items->take(4) as $item)
                                <img src="{{ $item->destination->cover_url }}" alt="" loading="lazy" data-fallback>
                            @endforeach
                        </div>
                        <div class="body">
                            <span class="eyebrow" style="font-size:11px;color:var(--brass)">{{ $it->duration_label }} · {{ $it->items->count() }} destinasi</span>
                            <h3><a href="{{ route('traveler.itinerary.show', $it) }}">{{ $it->title }}</a></h3>
                            <ol>
                                @foreach ($it->items as $item)<li>{{ $item->destination->name }} <small class="muted">· {{ $item->planned_duration }} mnt</small></li>@endforeach
                            </ol>
                            <footer>
                                <small class="muted">Diperbarui {{ $it->updated_at->diffForHumans() }}</small>
                                <div style="display:flex;gap:8px">
                                    <a class="btn btn-dark btn-sm" href="{{ route('traveler.itinerary.show', $it) }}"><x-icon name="route"/> Lihat peta / Ubah</a>
                                    <form method="POST" action="{{ route('traveler.itinerary.delete', $it) }}">@csrf @method('DELETE')<button class="btn btn-outline btn-sm" type="submit" data-confirm="Hapus itinerary “{{ $it->title }}”?" aria-label="Hapus"><x-icon name="trash"/></button></form>
                                </div>
                            </footer>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </div>
</section>
@endsection

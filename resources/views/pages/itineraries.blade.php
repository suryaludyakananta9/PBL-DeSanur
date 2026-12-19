@extends('layouts.app')
@section('title', __('Itinerary Saya'))
@section('tone', 'dark')
@section('content')
<x-page-hero :image="config('desanur.page_images.itineraries')" :eyebrow="__('ITINERARY SAYA')" :title="__('PERJALANAN')" :tagline="__('Rencana yang sudah kamu simpan')" :short="true" :cue="false"/>
<section class="section">
    <div class="wrap">
        @if ($itineraries->isEmpty())
            <div class="empty">
                <x-ornament/>
                <h3>{{ __('Belum ada itinerary tersimpan') }}</h3>
                <p>{{ __('Buat rencana di Trip Planner lalu tekan “Simpan Itinerary”.') }}</p>
                <a class="btn btn-dark" href="{{ route('planner.index') }}">{{ __('Mulai Buat Trip') }}</a>
            </div>
        @else
            <div class="split-head">
                <h2 class="display display-md" style="margin:0">{{ trans_choice(':count itinerary', $itineraries->count()) }}</h2>
                <a class="btn btn-dark" href="{{ route('planner.index') }}"><x-icon name="plus"/> {{ __('Itinerary baru') }}</a>
            </div>
            <div class="itin-grid">
                @foreach ($itineraries as $it)
                    @php($isNew = isset($seenBefore) && $it->created_at && $it->created_at->gt($seenBefore))
                    <article @class(['itin-card', 'reveal', 'is-new' => $isNew])>
                        <div class="strip">
                            @if ($isNew)<span class="itin-new">{{ __('Baru') }}</span>@endif
                            @foreach ($it->items->take(4) as $item)
                                <img src="{{ $item->destination->cover_url }}" alt="" loading="lazy" data-fallback>
                            @endforeach
                        </div>
                        <div class="body">
                            <span class="eyebrow" style="font-size:11px;color:var(--brass)">{{ $it->duration_label }} · {{ trans_choice(':count destinasi', $it->items->count()) }}</span>
                            <h3><a href="{{ route('traveler.itinerary.show', $it) }}">{{ $it->title }}</a></h3>
                            <ol>
                                @foreach ($it->items as $item)<li>{{ $item->destination->display_name }} <small class="muted">· {{ __(':count mnt', ['count' => $item->planned_duration]) }}</small>@if ($item->destination->status !== \App\Models\Destination::STATUS_PUBLISHED) <small class="stop-gone">{{ __('Tidak tersedia lagi') }}</small>@endif</li>@endforeach
                            </ol>
                            <footer>
                                <small class="muted">{{ __('Diperbarui :time', ['time' => $it->updated_at->diffForHumans()]) }}</small>
                                <div style="display:flex;gap:8px">
                                    <a class="btn btn-dark btn-sm" href="{{ route('traveler.itinerary.show', $it) }}"><x-icon name="route"/> {{ __('Lihat peta / Ubah') }}</a>
                                    <form method="POST" action="{{ route('traveler.itinerary.delete', $it) }}">@csrf @method('DELETE')<button class="btn btn-outline btn-sm" type="submit" data-confirm="{{ __('Hapus itinerary “:title”?', ['title' => $it->title]) }}" aria-label="{{ __('Hapus') }}"><x-icon name="trash"/></button></form>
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

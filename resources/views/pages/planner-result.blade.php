@extends('layouts.app')
@section('title', $mode === 'saved' ? $itinerary->title : 'Draft Itinerary')
@section('header_class', 'on-light')
@section('body_class', 'trip-body')
@section('no_footer', true)
@section('no_fab', true)

@php
    $user = auth()->user();
    $rupiah = fn ($v) => $v > 0 ? 'Rp'.number_format($v, 0, ',', '.') : 'Gratis';
    $pct = min(100, round($trip['used_minutes'] / max(1, $trip['duration_minutes']) * 100));
    $defaultTitle = 'Trip '.$trip['duration_label'].' di Sanur';
@endphp

@section('content')
<div class="trip-page" data-trip-page>
    <div class="trip-map" id="trip-map" aria-label="Peta rute itinerary"></div>

    {{-- Kontrol peta --}}
    <div class="map-controls">
        <button class="map-ctrl" type="button" data-locate title="Lacak lokasiku secara realtime"><x-icon name="locate"/><span class="lbl">Lokasi Saya</span></button>
        <button class="map-ctrl" type="button" data-fit title="Tampilkan seluruh rute"><x-icon name="expand"/><span class="lbl">Semua Rute</span></button>
        <button class="map-ctrl" type="button" data-tiles title="Ganti gaya peta"><x-icon name="layers"/><span class="lbl">Gaya Peta</span></button>
    </div>

    <div class="live-pill off" data-live-pill>
        <span class="dot"></span>
        <span data-live-text>Mengaktifkan lokasi realtime…</span>
    </div>

    {{-- Panel itinerary --}}
    @if ($mode === 'saved')
        <form id="itinerary-edit" method="POST" action="{{ route('traveler.itinerary.update', $itinerary) }}" class="trip-panel" data-edit-form>
        @csrf @method('PUT')
    @else
        <aside class="trip-panel">
    @endif

        <header>
            <span class="eyebrow" style="font-size:11px;color:var(--brass)">{{ $mode === 'saved' ? 'Itinerary Saya' : 'Draft Itinerary · belum disimpan' }}</span>
            @if ($mode === 'saved')
                <input class="title-input" name="title" value="{{ old('title', $itinerary->title) }}" maxlength="150" required aria-label="Judul itinerary">
                @error('title')<small class="error-text">{{ $message }}</small>@enderror
            @else
                <h1>{{ $defaultTitle }}</h1>
            @endif
            <div class="trip-stats">
                <div><small>Durasi</small><strong>{{ $trip['duration_label'] }}</strong></div>
                <div><small>Jadwal</small><strong>{{ $trip['start'] }}–{{ $trip['end'] }}</strong></div>
                <div><small>Est. biaya</small><strong>{{ $rupiah($trip['total_cost']) }}</strong></div>
            </div>
            <div class="time-track" title="{{ $trip['used_minutes'] }} dari {{ $trip['duration_minutes'] }} menit"><span style="width: {{ $pct }}%"></span></div>
            <small class="muted" style="font-size:13px">{{ count($trip['stops']) }} destinasi · {{ $trip['used_minutes'] }} / {{ $trip['duration_minutes'] }} menit · ±{{ str_replace('.', ',', $trip['total_distance_km']) }} km garis lurus</small>
        </header>

        <div class="trip-list" data-trip-list>
            <div class="origin-row"><span class="you"><x-icon name="navigation"/></span><span data-origin-text>Lokasi kamu (menunggu izin lokasi)</span></div>
            <div class="leg live" data-live-leg>Garis biru: dari lokasimu ke destinasi 1</div>

            @foreach ($trip['stops'] as $i => $stop)
                @php($d = $stop['destination'])
                @if ($i > 0)
                    <div class="leg">↓ ±{{ str_replace('.', ',', $stop['leg_km']) }} km garis lurus · jeda {{ config('desanur.planner.transfer_minutes') }} menit</div>
                @endif
                <div class="stop" data-stop="{{ $i }}" data-stop-id="{{ $d->id }}" tabindex="0">
                    <span class="num" data-num>{{ $stop['sequence'] }}</span>
                    <img src="{{ $d->cover_url }}" alt="" data-fallback>
                    <div>
                        <div class="time">{{ $stop['arrive'] }} – {{ $stop['depart'] }}</div>
                        <h3>{{ $d->name }}</h3>
                        <div class="sub">{{ $d->category->name }} · {{ $stop['planned_duration'] }} mnt · {{ $d->price_label }}</div>
                        <div class="tools">
                            <a href="https://www.google.com/maps/dir/?api=1&destination={{ $d->latitude }},{{ $d->longitude }}" target="_blank" rel="noopener" data-dir-link data-lat="{{ $d->latitude }}" data-lng="{{ $d->longitude }}"><x-icon name="navigation"/> Arahkan</a>
                            <a href="{{ route('destination.detail', $d->slug) }}"><x-icon name="info"/> Detail</a>
                            @if ($mode === 'saved')
                                <button type="button" data-move="-1" title="Naikkan urutan"><x-icon name="up"/></button>
                                <button type="button" data-move="1" title="Turunkan urutan"><x-icon name="chev-down"/></button>
                                <button type="button" data-remove title="Hapus dari itinerary"><x-icon name="trash"/></button>
                                <input type="hidden" data-item-id value="{{ $d->id }}">
                                <input type="hidden" data-item-duration value="{{ $stop['planned_duration'] }}">
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach

            @if ($trip['has_unpriced'])
                <p class="muted" style="font-size:13px;margin-top:14px">* Beberapa destinasi belum memiliki data harga, sehingga estimasi biaya bisa lebih tinggi.</p>
            @endif
            <p class="muted" style="font-size:12px;margin-top:14px">Garis pada peta adalah garis lurus penghubung (bukan rute jalan). Untuk navigasi jalan, gunakan Google Maps.</p>
        </div>

        <div class="trip-actions">
            <a class="gmaps-btn" href="{{ $trip['google_maps_url'] }}" target="_blank" rel="noopener" data-gmaps>
                <svg class="g" viewBox="0 0 24 24" aria-hidden="true"><path fill="#34A853" d="M12 22s-7-6.2-7-12a7 7 0 0 1 3.1-5.8L12 11z"/><path fill="#4285F4" d="M19 10c0 5.8-7 12-7 12l4-9.2z"/><path fill="#FBBC04" d="M8.1 4.2A7 7 0 0 1 19 10l-7 1z"/><path fill="#EA4335" d="M8.1 4.2 12 11l-6.9-.6A7 7 0 0 1 8.1 4.2z"/><circle cx="12" cy="10" r="2.6" fill="#fff"/></svg>
                Buka di Google Maps
            </a>
            <div class="row">
                @if ($mode === 'saved')
                    <button class="btn btn-dark" type="submit">Simpan Perubahan</button>
                    <button class="btn btn-outline" type="submit" form="itinerary-delete" data-confirm="Hapus itinerary ini?">Hapus</button>
                @else
                    @if ($user?->isWisatawan())
                        <button class="btn btn-dark" type="button" data-open-save>Simpan Itinerary</button>
                    @elseif ($user?->isAdmin())
                        <span class="btn btn-dark is-disabled" title="Khusus Wisatawan">Simpan (khusus Wisatawan)</span>
                    @else
                        <a class="btn btn-dark" href="{{ route('planner.save-intent') }}" title="Kamu akan diarahkan ke halaman Login">Simpan Itinerary</a>
                    @endif
                    <a class="btn btn-outline" href="{{ route('planner.index') }}#susun">Ubah Rencana</a>
                @endif
            </div>
            @if ($mode === 'saved')
                <a class="link-arrow" style="justify-self:center;font-size:13px" href="{{ route('traveler.itineraries') }}"><x-icon name="arrow-left"/> Kembali ke Itinerary Saya</a>
            @endif
        </div>

    @if ($mode === 'saved')
        </form>
        <form id="itinerary-delete" method="POST" action="{{ route('traveler.itinerary.delete', $itinerary) }}" hidden>@csrf @method('DELETE')</form>
    @else
        </aside>
    @endif
</div>

{{-- Modal simpan itinerary (UC-09) --}}
@if ($mode === 'draft' && $user?->isWisatawan())
    <div class="modal" data-save-modal @if (! $openSave && ! $errors->has('title')) hidden @endif>
        <form class="modal-card" method="POST" action="{{ route('traveler.itinerary.store') }}">
            @csrf
            <span class="eyebrow" style="color:var(--brass)">Simpan Itinerary</span>
            <h2 class="display display-sm">Beri nama perjalananmu</h2>
            <label class="field">
                <span>Judul itinerary</span>
                <input class="input" name="title" maxlength="150" value="{{ old('title', $defaultTitle) }}" required autofocus>
                @error('title')<small class="error-text">{{ $message }}</small>@enderror
            </label>
            <p class="muted" style="margin:0;font-size:14px">{{ count($trip['stops']) }} destinasi beserta urutannya akan disimpan ke Itinerary Saya.</p>
            <div style="display:flex;gap:10px;flex-wrap:wrap">
                <button class="btn btn-dark" type="submit">Simpan</button>
                <button class="btn btn-outline" type="button" data-close-save>Batal</button>
            </div>
        </form>
    </div>
@endif

@php($tripJson = ['stops' => $trip['map'], 'center' => config('desanur.center'), 'mode' => $mode])
<script type="application/json" id="trip-data">{!! json_encode($tripJson, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) !!}</script>
@endsection

@extends('layouts.app')
@section('title', $mode === 'saved' ? $itinerary->title : __('Draft Itinerary'))
@section('header_class', 'on-light')
@section('body_class', 'trip-body')
@section('no_footer', true)
@section('no_fab', true)

@php
    $user = auth()->user();
    $rupiah = fn ($v) => $v > 0 ? \App\Support\Format::rupiah($v) : __('Gratis');
    $pct = min(100, round($trip['used_minutes'] / max(1, $trip['duration_minutes']) * 100));
    $defaultTitle = __('Trip :duration di Sanur', ['duration' => $trip['duration_label']]);
    // Destinasi yang sudah dijadikan draft oleh Admin setelah itinerary disusun/disimpan.
    $isGone = fn ($d) => $d->status !== \App\Models\Destination::STATUS_PUBLISHED;
    $hasGone = collect($trip['stops'])->contains(fn ($s) => $isGone($s['destination']));
@endphp

@section('content')
<div class="trip-page" data-trip-page>
    <div class="trip-map notranslate" translate="no" id="trip-map" aria-label="{{ __('Peta rute itinerary') }}"></div>

    {{-- Kontrol peta --}}
    <div class="map-controls">
        <button class="map-ctrl" type="button" data-locate title="{{ __('Lacak lokasiku secara realtime') }}"><x-icon name="locate"/><span class="lbl">{{ __('Lokasi Saya') }}</span></button>
        <button class="map-ctrl" type="button" data-fit title="{{ __('Tampilkan seluruh rute') }}"><x-icon name="expand"/><span class="lbl">{{ __('Semua Rute') }}</span></button>
        <button class="map-ctrl" type="button" data-tiles title="{{ __('Ganti gaya peta') }}"><x-icon name="layers"/><span class="lbl">{{ __('Gaya Peta') }}</span></button>
    </div>

    <div class="live-pill off" data-live-pill>
        <span class="dot"></span>
        <span data-live-text>{{ __('Mengaktifkan lokasi realtime…') }}</span>
    </div>

    {{-- Panel itinerary --}}
    @if ($mode === 'saved')
        <form id="itinerary-edit" method="POST" action="{{ route('traveler.itinerary.update', $itinerary) }}" class="trip-panel" data-edit-form>
        @csrf @method('PUT')
    @else
        <aside class="trip-panel">
    @endif

        <header>
            <span class="eyebrow" style="font-size:11px;color:var(--brass)">{{ $mode === 'saved' ? __('Itinerary Saya') : __('Draft Itinerary · belum disimpan') }}</span>
            @if ($mode === 'saved')
                <h1 class="sr-only">{{ $itinerary->title }}</h1>
                <input class="title-input" name="title" value="{{ old('title', $itinerary->title) }}" minlength="3" maxlength="150" required aria-label="{{ __('Judul itinerary') }}">
                @error('title')<small class="error-text">{{ $message }}</small>@enderror
            @else
                <h1>{{ $defaultTitle }}</h1>
            @endif
            <div class="trip-stats">
                <div><small>{{ __('Durasi') }}</small><strong>{{ $trip['duration_label'] }}</strong></div>
                <div><small>{{ __('Jadwal') }}</small><strong>{{ $trip['start'] }}–{{ $trip['end'] }}</strong></div>
                <div><small>{{ __('Est. biaya') }}</small><strong>{{ $rupiah($trip['total_cost']) }}</strong></div>
            </div>
            <div class="time-track" title="{{ __(':used dari :total menit', ['used' => $trip['used_minutes'], 'total' => $trip['duration_minutes']]) }}"><span style="width: {{ $pct }}%"></span></div>
            <small class="muted" style="font-size:13px">{{ trans_choice(':count destinasi', count($trip['stops'])) }} · {{ __(':used / :total menit', ['used' => $trip['used_minutes'], 'total' => $trip['duration_minutes']]) }} · {{ __('±:km km garis lurus', ['km' => \App\Support\Format::km($trip['total_distance_km'])]) }}</small>
        </header>

        <div class="trip-list" data-trip-list>
            <div class="origin-row"><span class="you"><x-icon name="navigation"/></span><span data-origin-text>{{ __('Lokasi kamu (menunggu izin lokasi)') }}</span></div>
            <div class="leg live" data-live-leg>{{ __('Garis biru: dari lokasimu ke destinasi 1') }}</div>

            @foreach ($trip['stops'] as $i => $stop)
                @php($d = $stop['destination'])
                @if ($i > 0)
                    <div class="leg">↓ {{ __('±:km km garis lurus', ['km' => \App\Support\Format::km($stop['leg_km'])]) }} · {{ __('jeda :minutes menit', ['minutes' => config('desanur.planner.transfer_minutes')]) }}</div>
                @endif
                @php($gone = $isGone($d))
                <div @class(['stop', 'is-gone' => $gone]) data-stop="{{ $i }}" data-stop-id="{{ $d->id }}" tabindex="0">
                    <div class="stop-side">
                        <span class="num" data-num>{{ $stop['sequence'] }}</span>
                        @if ($mode === 'saved')
                            {{-- Tombol urutan di bawah nomor agar baris alat tidak terpecah dua --}}
                            <button type="button" data-move="-1" title="{{ __('Naikkan urutan') }}" aria-label="{{ __('Naikkan urutan') }}"><x-icon name="up"/></button>
                            <button type="button" data-move="1" title="{{ __('Turunkan urutan') }}" aria-label="{{ __('Turunkan urutan') }}"><x-icon name="chev-down"/></button>
                        @endif
                    </div>
                    <img src="{{ $d->cover_url }}" alt="" data-fallback>
                    <div>
                        <div class="time">{{ $stop['arrive'] }} – {{ $stop['depart'] }}</div>
                        <h3>{{ $d->display_name }}</h3>
                        @if ($gone)<span class="stop-gone">{{ __('Tidak tersedia lagi') }}</span>@endif
                        <div class="sub">{{ $d->category->display_name }} · {{ __(':count mnt', ['count' => $stop['planned_duration']]) }} · {{ $d->price_label }}</div>
                        <div class="tools">
                            <a href="https://www.google.com/maps/dir/?api=1&destination={{ $d->latitude }},{{ $d->longitude }}" target="_blank" rel="noopener noreferrer" data-dir-link data-lat="{{ $d->latitude }}" data-lng="{{ $d->longitude }}"><x-icon name="navigation"/> {{ __('Arahkan') }}</a>
                            @unless ($gone)
                                <a href="{{ route('destination.detail', $d->slug) }}"><x-icon name="info"/> {{ __('Detail') }}</a>
                            @endunless
                            @if ($mode === 'saved')
                                <button type="button" data-remove title="{{ __('Hapus dari itinerary') }}" aria-label="{{ __('Hapus dari itinerary') }}"><x-icon name="trash"/></button>
                                <input type="hidden" data-item-id value="{{ $d->id }}">
                                <input type="hidden" data-item-duration value="{{ $stop['planned_duration'] }}">
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach

            @if ($hasGone)
                <p class="stop-gone-note">{{ __('Destinasi bertanda “Tidak tersedia lagi” sudah tidak ditampilkan di DeSanur, jadi halaman detailnya tidak bisa dibuka. Kamu bisa menghapusnya dari itinerary lalu simpan perubahan.') }}</p>
            @endif
            @if ($trip['has_unpriced'])
                <p class="muted" style="font-size:13px;margin-top:14px">{{ __('* Beberapa destinasi belum memiliki data harga, sehingga estimasi biaya bisa lebih tinggi.') }}</p>
            @endif
            <p class="muted" style="font-size:12px;margin-top:14px">{{ __('Garis pada peta adalah garis lurus penghubung (bukan rute jalan). Untuk navigasi jalan, gunakan Google Maps.') }}</p>
        </div>

        <div class="trip-actions">
            <a class="gmaps-btn" href="{{ $trip['google_maps_url'] }}" target="_blank" rel="noopener noreferrer" data-gmaps>
                <svg class="g" viewBox="0 0 24 24" aria-hidden="true"><path fill="#34A853" d="M12 22s-7-6.2-7-12a7 7 0 0 1 3.1-5.8L12 11z"/><path fill="#4285F4" d="M19 10c0 5.8-7 12-7 12l4-9.2z"/><path fill="#FBBC04" d="M8.1 4.2A7 7 0 0 1 19 10l-7 1z"/><path fill="#EA4335" d="M8.1 4.2 12 11l-6.9-.6A7 7 0 0 1 8.1 4.2z"/><circle cx="12" cy="10" r="2.6" fill="#fff"/></svg>
                {{ __('Buka di Google Maps') }}
            </a>
            <div class="row">
                @if ($mode === 'saved')
                    <button class="btn btn-dark" type="submit">{{ __('Simpan Perubahan') }}</button>
                    <button class="btn btn-outline" type="submit" form="itinerary-delete" data-confirm="{{ __('Hapus itinerary ini?') }}">{{ __('Hapus') }}</button>
                @else
                    @if ($user?->isWisatawan())
                        <button class="btn btn-dark" type="button" data-open-save>{{ __('Simpan Itinerary') }}</button>
                    @else
                        {{-- Halaman hasil hanya untuk pengguna login; akun Admin tidak menyimpan itinerary --}}
                        <span class="btn btn-dark is-disabled" title="{{ __('Khusus Wisatawan') }}">{{ __('Simpan (khusus Wisatawan)') }}</span>
                    @endif
                    <a class="btn btn-outline" href="{{ route('planner.index') }}#susun">{{ __('Ubah Rencana') }}</a>
                @endif
            </div>
            @if ($mode === 'saved')
                <a class="link-arrow" style="justify-self:center;font-size:13px" href="{{ route('traveler.itineraries') }}"><x-icon name="arrow-left"/> {{ __('Kembali ke Itinerary Saya') }}</a>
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
            <span class="eyebrow" style="color:var(--brass)">{{ __('Simpan Itinerary') }}</span>
            <h2 class="display display-sm">{{ __('Beri nama perjalananmu') }}</h2>
            <label class="field">
                <span>{{ __('Judul itinerary') }}</span>
                <input class="input" name="title" minlength="3" maxlength="150" value="{{ old('title', $defaultTitle) }}" required autofocus>
                @error('title')<small class="error-text">{{ $message }}</small>@enderror
            </label>
            <p class="muted" style="margin:0;font-size:14px">{{ __(':count destinasi beserta urutannya akan disimpan ke Itinerary Saya.', ['count' => count($trip['stops'])]) }}</p>
            <div style="display:flex;gap:10px;flex-wrap:wrap">
                <button class="btn btn-dark" type="submit">{{ __('Simpan') }}</button>
                <button class="btn btn-outline" type="button" data-close-save>{{ __('Batal') }}</button>
            </div>
        </form>
    </div>
@endif

@php($tripJson = ['stops' => $trip['map'], 'center' => config('desanur.center'), 'mode' => $mode])
<script type="application/json" id="trip-data">{!! json_encode($tripJson, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) !!}</script>
@endsection

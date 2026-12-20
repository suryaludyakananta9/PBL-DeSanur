@extends('layouts.app')
@php($d = $destination)
@section('title', $d->display_name)
@section('description', \Illuminate\Support\Str::limit($d->display_description, 150))
@section('tone', 'dark')
@section('og_image', $destination->images->isNotEmpty() || \App\Support\GoogleFoto::aktif() ? $destination->cover_url : asset('images/og-desanur.jpg'))

@section('subbar')
    <div class="crumbs">
        <a class="lead" href="{{ route('explore') }}">{{ __('Explore') }}</a>
        <span class="sep">&gt;</span>
        <a class="dim" href="{{ route('explore', ['kategori' => $d->category->slug]) }}">{{ $d->category->display_name }}</a>
        <strong>{{ $d->display_name }}</strong>
    </div>
    <div class="section-links">
        <a href="#ringkasan" class="dim">{{ __('Ringkasan') }} <x-icon name="arrow-up-right"/></a>
        @if ($d->hasCoordinates())<a href="#peta">{{ __('Peta') }} <x-icon name="pin"/></a>@endif
        <a href="#ulasan">{{ __('Ulasan') }} <x-icon name="chat"/></a>
        <form method="POST" action="{{ route('planner.pick', $d) }}">@csrf<button class="btn-chip" type="submit">{{ in_array($d->id, session('trip_picks', [])) ? __('Hapus dari Trip') : __('Tambah ke Trip') }}</button></form>
    </div>
@endsection

@section('content')
{{-- Hero ala AYANA: label, judul serif besar, tagline miring --}}
<section class="page-hero" data-tone="dark">
    <div class="page-hero-media"><img src="{{ $d->images->isEmpty() && ! \App\Support\GoogleFoto::aktif() ? asset('images/hero-kosong.svg') : $d->cover_url }}" alt="{{ $d->cover_alt }}" data-fallback data-fallback-src="{{ asset('images/hero-kosong.svg') }}"></div>
    <div class="page-hero-inner" style="padding-top:calc(var(--header-h) + 140px)">
        <span class="eyebrow">{{ mb_strtoupper($d->zone_label) }} · {{ mb_strtoupper($d->category->display_name) }}</span>
        <h1 class="display display-lg split-line in" style="margin:0;max-width:16ch"><span>{{ $d->display_name }}</span></h1>
        <p class="tagline" style="margin:0">{{ $d->opening_hours ? __('Buka :hours', ['hours' => $d->display_opening_hours]) : __('Kawasan Sanur, Bali') }}</p>
    </div>
    <span class="scroll-cue">{{ __('Gulir') }}</span>
    @if ($cover = $d->images->first())
        @if ($cover->credit)<span class="photo-credit">{{ $cover->credit }}</span>@endif
    @endif
    @if ($d->images->isEmpty() && \App\Support\GoogleFoto::aktif() && ($gf0 = \App\Support\GoogleFoto::daftar($d)[0] ?? null))
        <span class="photo-credit">{{ __('Foto: :credit', ['credit' => $gf0['author'].' · Google Maps']) }}</span>
    @endif
</section>

{{-- Ringkasan --}}
<section class="section section-sand" id="ringkasan">
    <div class="wrap detail-intro">
        <span class="eyebrow reveal" style="color:var(--brass)">{{ $d->category->display_name }}</span>
        <h2 class="display display-md reveal reveal-d1" style="margin:16px 0 0">{{ $d->display_name }}</h2>
        <div class="reveal reveal-d1" style="margin-top:22px"><x-ornament/></div>
        <p class="lede reveal reveal-d2">{{ $d->display_description }}</p>

        <div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap;margin-top:34px" class="reveal reveal-d3">
            @auth
                <livewire:traveler.favorite.favorite-button :destination-id="$d->id" variant="pill" />
            @else
                <a class="pick-pill" href="{{ route('login') }}"><x-icon name="heart"/> {{ __('Login untuk Favorit & Review') }}</a>
            @endauth
            @if ($d->hasCoordinates())
                <livewire:public.planner.trip-pick-button :destination-id="$d->id" />
            @endif
            <a class="pick-pill" href="{{ $d->googleMapsUrl() }}" target="_blank" rel="noopener noreferrer"><x-icon name="navigation"/> {{ __('Buka di Google Maps') }}</a>
        </div>

        <div class="facts reveal">
            <div class="fact"><span class="label"><x-icon name="wallet"/> {{ __('Harga / Estimasi biaya') }}</span><strong>{{ $d->price_label }}</strong><small>{{ __('per orang') }}</small></div>
            <div class="fact"><span class="label"><x-icon name="clock"/> {{ __('Jam operasional') }}</span><strong>{{ $d->opening_hours ? $d->display_opening_hours : __('Belum ada data') }}</strong></div>
            <div class="fact"><span class="label"><x-icon name="route"/> {{ __('Estimasi kunjungan') }}</span><strong>±{{ $d->visit_label }}</strong></div>
            <div class="fact"><span class="label"><x-icon name="pin"/> {{ __('Alamat') }}</span><strong style="font-size:19px">{{ $d->address ?: __('Kawasan Sanur') }}</strong><small>{{ $d->zone_label }}</small></div>
        </div>

        {{-- KNF-07: data dapat ditelusuri sumbernya; yang belum diverifikasi tidak ditampilkan sebagai fakta pasti --}}
        <div class="verify-note">
            @if ($d->isVerified())
                <span class="badge ok"><x-icon name="shield"/> {{ __('Terverifikasi :date', ['date' => $d->verified_at->translatedFormat('d M Y')]) }}</span>
            @else
                <span class="badge warn"><x-icon name="info"/> {{ __('Estimasi, belum diverifikasi') }}</span>
                <span>{{ __('Harga & jam dapat berubah, konfirmasi ke pengelola sebelum berkunjung.') }}</span>
            @endif
            @if ($d->source_url)
                <a href="{{ $d->source_url }}" target="_blank" rel="noopener noreferrer">{{ __('Sumber informasi') }}</a>
            @endif
        </div>

        @if ($d->facilities->isNotEmpty())
            <div class="facility-list">
                @foreach ($d->facilities as $f)<span title="{{ $f->display_description }}">{{ $f->display_name }}</span>@endforeach
            </div>
        @endif
    </div>
</section>

{{-- Galeri --}}
@if ($d->images->isNotEmpty())
<section class="section" style="padding-bottom:0">
    <div class="wrap">
        <div @class(['gallery', 'single' => $d->images->count() === 1, 'duo' => $d->images->count() === 2])>
            @foreach ($d->images->take(4) as $image)
                <figure class="reveal"><img src="{{ $image->url }}" alt="{{ $image->display_alt }}" loading="lazy" data-fallback><figcaption>{{ $image->display_alt }}@if ($image->credit)<small>{{ $image->credit }}</small>@endif</figcaption></figure>
            @endforeach
        </div>
    </div>
</section>
@elseif (count($gfoto = \App\Support\GoogleFoto::daftar($d)))
<section class="section" style="padding-bottom:0">
    <div class="wrap">
        <div @class(['gallery', 'single' => count($gfoto) === 1, 'duo' => count($gfoto) === 2])>
            @foreach ($gfoto as $i => $foto)
                <figure class="reveal"><img src="{{ \App\Support\GoogleFoto::url($d, $i) }}" alt="{{ $d->display_name }}" loading="lazy" data-fallback><figcaption>{{ $d->display_name }}<small>{{ __('Foto: :credit', ['credit' => $foto['author'].' · Google Maps']) }}</small></figcaption></figure>
            @endforeach
        </div>
    </div>
</section>
@else
<section class="section" style="padding-bottom:0">
    <div class="wrap">
        <div class="photo-pending reveal">
            <strong>{{ __('Foto asli tempat ini sedang diambil tim DeSanur.') }}</strong>
            <span>{{ __('Kami tidak memakai foto ilustrasi. Sementara itu, lihat foto asli kiriman pengunjung di Google Maps.') }}</span>
            <a class="btn btn-dark" href="https://www.google.com/maps/search/?api=1&query={{ urlencode($d->name.' Sanur Bali') }}" target="_blank" rel="noopener">{{ __('Lihat foto di Google Maps') }} →</a>
        </div>
    </div>
</section>
@endif

{{-- Peta lokasi (Leaflet + OpenStreetMap). Jika koordinat tidak tersedia, hanya informasi tekstual. --}}
<section class="section" id="peta">
    <div class="wrap">
        @if ($d->hasCoordinates())
            <div class="map-block reveal">
                <div class="map" id="destination-map" data-lat="{{ $d->latitude }}" data-lng="{{ $d->longitude }}" data-name="{{ $d->display_name }}" data-image="{{ $d->cover_url }}"></div>
                <aside>
                    <span class="eyebrow" style="color:var(--brass)">{{ __('Lokasi') }}</span>
                    <h3 class="display display-sm" style="margin:0">{{ $d->zone_label }}</h3>
                    <p class="muted" style="margin:0">{{ $d->address }}</p>
                    <p class="muted" style="margin:0;font-size:14px">{{ __('Koordinat') }} {{ number_format($d->latitude, 5) }}, {{ number_format($d->longitude, 5) }}</p>
                    <a class="btn btn-dark" href="{{ $d->googleMapsUrl() }}" target="_blank" rel="noopener noreferrer"><x-icon name="navigation"/> {{ __('Buka di Google Maps') }}</a>
                    <a class="link-arrow" href="{{ route('planner.index') }}">{{ __('Masukkan ke rencana perjalanan') }} <x-icon name="arrow"/></a>
                </aside>
            </div>
        @else
            <div class="alert">{{ __('Koordinat destinasi ini belum tersedia, sehingga peta tidak ditampilkan. Alamat: :address.', ['address' => $d->address ?: __('kawasan Sanur')]) }}</div>
        @endif
    </div>
</section>

{{-- Ulasan --}}
<section class="section section-sand" id="ulasan">
    <div class="wrap reviews-grid">
        <div>
            <span class="eyebrow" style="color:var(--brass)">{{ __('Ulasan Wisatawan') }}</span>
            <h2 class="display display-md" style="margin:14px 0 8px">
                @if ($d->rating) {{ number_format($d->rating, 1) }} <span class="stars" style="font-size:.5em">★★★★★</span> @else {{ __('Belum ada ulasan') }} @endif
            </h2>
            <p class="muted" style="margin:0 0 20px">{{ trans_choice(':count ulasan disetujui', $d->approvedReviews->count()) }} · {{ __('ulasan baru tampil setelah dimoderasi admin.') }}</p>
            @forelse ($d->approvedReviews as $review)
                <article class="review">
                    <header>
                        <div class="who"><span class="avatar">{{ \Illuminate\Support\Str::substr($review->user->name, 0, 1) }}</span><div><strong>{{ $review->user->name }}</strong><br><small class="muted">{{ $review->created_at->translatedFormat('d M Y') }}</small></div></div>
                        <span class="stars">{{ str_repeat('★', $review->rating) }}<span style="color:var(--stone)">{{ str_repeat('★', 5 - $review->rating) }}</span></span>
                    </header>
                    <p>“{{ $review->comment }}”</p>
                </article>
            @empty
                <div class="review"><p class="muted">{{ __('Jadilah yang pertama membagikan pengalaman di :name.', ['name' => $d->display_name]) }}</p></div>
            @endforelse
        </div>

        <div>
            @auth
                @if (auth()->user()->isWisatawan())
                    <form class="review-form" method="POST" action="{{ route('traveler.review.store', $d) }}">
                        @csrf
                        <h3 class="display display-sm" style="margin:0">{{ __('Beri Review') }}</h3>
                        @if ($myPendingReview)
                            <div class="alert">{!! __('Review kamu sebelumnya masih :status menunggu moderasi admin.', ['status' => '<strong>'.e(__('pending')).'</strong>']) !!}</div>
                        @endif
                        <div class="field">
                            <span>{{ __('Rating (1–5)') }}</span>
                            <div class="rating-input">
                                @for ($i = 5; $i >= 1; $i--)
                                    <input type="radio" id="r{{ $i }}" name="rating" value="{{ $i }}" @checked(old('rating') == $i) @if ($i === 5) required @endif><label for="r{{ $i }}" title="{{ trans_choice(':count bintang', $i) }}">★</label>
                                @endfor
                            </div>
                            @error('rating')<small class="error-text">{{ $message }}</small>@enderror
                        </div>
                        <label class="field">
                            <span>{{ __('Komentar') }}</span>
                            <textarea class="textarea boxed" name="comment" minlength="{{ config('desanur.validation.comment_min') }}" maxlength="{{ config('desanur.validation.comment_max') }}" required placeholder="{{ __('Ceritakan pengalamanmu…') }}">{{ old('comment') }}</textarea>
                            @error('comment')<small class="error-text">{{ $message }}</small>@enderror
                        </label>
                        <button class="btn btn-dark" type="submit">{{ __('Kirim Review') }}</button>
                        <small class="muted">{!! __('Review baru berstatus :status sampai disetujui Admin.', ['status' => '<em>'.e(__('pending')).'</em>']) !!}</small>
                    </form>
                @else
                    <div class="review-form"><p class="muted" style="margin:0">{!! __('Akun admin tidak dapat memberi review. Kelola ulasan melalui :link.', ['link' => '<a href="'.e(route('admin.reviews')).'" style="text-decoration:underline">'.e(__('Moderasi Review')).'</a>']) !!}</p></div>
                @endif
            @else
                <div class="review-form">
                    <h3 class="display display-sm" style="margin:0">{{ __('Pernah ke sini?') }}</h3>
                    <p class="muted" style="margin:0">{{ __('Login sebagai Wisatawan untuk memberi rating, komentar, dan menyimpan favorit.') }}</p>
                    <a class="btn btn-dark" href="{{ route('login') }}">{{ __('Login untuk Review') }}</a>
                </div>
            @endauth
        </div>
    </div>
</section>

@if ($related->isNotEmpty())
<section class="section">
    <div class="wrap">
        <div class="split-head">
            <h2 class="display display-md" style="margin:0">{{ __(':category lainnya', ['category' => $d->category->display_name]) }}</h2>
            <a class="link-arrow" href="{{ route('explore', ['kategori' => $d->category->slug]) }}">{{ __('Lihat kategori') }} <x-icon name="arrow"/></a>
        </div>
        <div class="cards-grid">
            @foreach ($related as $item)<x-destination-card :destination="$item" class="reveal"/>@endforeach
        </div>
    </div>
</section>
@endif
@endsection

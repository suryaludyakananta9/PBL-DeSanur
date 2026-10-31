@extends('layouts.app')
@php($d = $destination)
@section('title', $d->name)
@section('description', \Illuminate\Support\Str::limit($d->description, 150))
@section('tone', 'dark')

@section('subbar')
    <div class="crumbs">
        <a class="lead" href="{{ route('explore') }}">Explore</a>
        <span class="sep">&gt;</span>
        <a class="dim" href="{{ route('explore', ['kategori' => $d->category->slug]) }}">{{ $d->category->name }}</a>
        <strong>{{ $d->name }}</strong>
    </div>
    <div class="section-links">
        <a href="#ringkasan" class="dim">Ringkasan <x-icon name="arrow-up-right"/></a>
        @if ($d->hasCoordinates())<a href="#peta">Peta <x-icon name="pin"/></a>@endif
        <a href="#ulasan">Ulasan <x-icon name="chat"/></a>
        <form method="POST" action="{{ route('planner.pick', $d) }}">@csrf<button class="btn-chip" type="submit">{{ in_array($d->id, session('trip_picks', [])) ? 'Hapus dari Trip' : 'Tambah ke Trip' }}</button></form>
    </div>
@endsection

@section('content')
{{-- Hero ala AYANA: label, judul serif besar, tagline miring --}}
<section class="page-hero" data-tone="dark">
    <div class="page-hero-media"><img src="{{ $d->cover_url }}" alt="{{ $d->images->first()?->alt_text ?? $d->name }}" data-fallback></div>
    <div class="page-hero-inner" style="padding-top:calc(var(--header-h) + 140px)">
        <span class="eyebrow">{{ strtoupper($d->zone_label) }} · {{ strtoupper($d->category->name) }}</span>
        <h1 class="display display-lg split-line in" style="margin:0;max-width:16ch"><span>{{ $d->name }}</span></h1>
        <p class="tagline" style="margin:0">{{ $d->opening_hours ? 'Buka '.$d->opening_hours : 'Kawasan Sanur, Bali' }}</p>
    </div>
    <span class="scroll-cue">Gulir</span>
</section>

{{-- Ringkasan --}}
<section class="section section-sand" id="ringkasan">
    <div class="wrap detail-intro">
        <span class="eyebrow reveal" style="color:var(--brass)">{{ $d->category->name }}</span>
        <h2 class="display display-md reveal reveal-d1" style="margin:16px 0 0">{{ $d->name }}</h2>
        <div class="reveal reveal-d1" style="margin-top:22px"><x-ornament/></div>
        <p class="lede reveal reveal-d2">{{ $d->description }}</p>

        <div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap;margin-top:34px" class="reveal reveal-d3">
            @auth
                <livewire:traveler.favorite.favorite-button :destination-id="$d->id" variant="pill" />
            @else
                <a class="pick-pill" href="{{ route('login') }}"><x-icon name="heart"/> Login untuk Favorit &amp; Review</a>
            @endauth
            @if ($d->hasCoordinates())
                <livewire:public.planner.trip-pick-button :destination-id="$d->id" />
            @endif
            <a class="pick-pill" href="{{ $d->googleMapsUrl() }}" target="_blank" rel="noopener"><x-icon name="navigation"/> Buka di Google Maps</a>
        </div>

        <div class="facts reveal">
            <div class="fact"><span class="label"><x-icon name="wallet"/> Harga / Estimasi biaya</span><strong>{{ $d->price_label }}</strong><small>per orang</small></div>
            <div class="fact"><span class="label"><x-icon name="clock"/> Jam operasional</span><strong>{{ $d->opening_hours ?: 'Belum ada data' }}</strong></div>
            <div class="fact"><span class="label"><x-icon name="route"/> Estimasi kunjungan</span><strong>±{{ $d->visit_label }}</strong></div>
            <div class="fact"><span class="label"><x-icon name="pin"/> Alamat</span><strong style="font-size:19px">{{ $d->address ?: 'Kawasan Sanur' }}</strong><small>{{ $d->zone_label }}</small></div>
        </div>

        {{-- KNF-07: data dapat ditelusuri sumbernya; yang belum diverifikasi tidak ditampilkan sebagai fakta pasti --}}
        <div class="verify-note">
            @if ($d->isVerified())
                <span class="badge ok"><x-icon name="shield"/> Terverifikasi {{ $d->verified_at->translatedFormat('d M Y') }}</span>
            @else
                <span class="badge warn"><x-icon name="info"/> Estimasi — belum diverifikasi</span>
                <span>Harga &amp; jam dapat berubah, konfirmasi ke pengelola sebelum berkunjung.</span>
            @endif
            @if ($d->source_url)
                <a href="{{ $d->source_url }}" target="_blank" rel="noopener">Sumber informasi</a>
            @endif
        </div>

        @if ($d->facilities->isNotEmpty())
            <div class="facility-list">
                @foreach ($d->facilities as $f)<span title="{{ $f->description }}">{{ $f->name }}</span>@endforeach
            </div>
        @endif
    </div>
</section>

{{-- Galeri --}}
@if ($d->images->isNotEmpty())
<section class="section" style="padding-bottom:0">
    <div class="wrap">
        <div @class(['gallery', 'single' => $d->images->count() === 1])>
            @foreach ($d->images->take(3) as $image)
                <figure class="reveal"><img src="{{ $image->url }}" alt="{{ $image->alt_text }}" loading="lazy" data-fallback><figcaption>{{ $image->alt_text }}</figcaption></figure>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- Peta lokasi (Leaflet + OpenStreetMap). Jika koordinat tidak tersedia, hanya informasi tekstual. --}}
<section class="section" id="peta">
    <div class="wrap">
        @if ($d->hasCoordinates())
            <div class="map-block reveal">
                <div class="map" id="destination-map" data-lat="{{ $d->latitude }}" data-lng="{{ $d->longitude }}" data-name="{{ $d->name }}" data-image="{{ $d->cover_url }}"></div>
                <aside>
                    <span class="eyebrow" style="color:var(--brass)">Lokasi</span>
                    <h3 class="display display-sm" style="margin:0">{{ $d->zone_label }}</h3>
                    <p class="muted" style="margin:0">{{ $d->address }}</p>
                    <p class="muted" style="margin:0;font-size:14px">Koordinat {{ number_format($d->latitude, 5) }}, {{ number_format($d->longitude, 5) }}</p>
                    <a class="btn btn-dark" href="{{ $d->googleMapsUrl() }}" target="_blank" rel="noopener"><x-icon name="navigation"/> Buka di Google Maps</a>
                    <a class="link-arrow" href="{{ route('planner.index') }}">Masukkan ke rencana perjalanan <x-icon name="arrow"/></a>
                </aside>
            </div>
        @else
            <div class="alert">Koordinat destinasi ini belum tersedia, sehingga peta tidak ditampilkan. Alamat: {{ $d->address ?: 'kawasan Sanur' }}.</div>
        @endif
    </div>
</section>

{{-- Ulasan --}}
<section class="section section-sand" id="ulasan">
    <div class="wrap reviews-grid">
        <div>
            <span class="eyebrow" style="color:var(--brass)">Ulasan Wisatawan</span>
            <h2 class="display display-md" style="margin:14px 0 8px">
                @if ($d->rating) {{ number_format($d->rating, 1) }} <span class="stars" style="font-size:.5em">★★★★★</span> @else Belum ada ulasan @endif
            </h2>
            <p class="muted" style="margin:0 0 20px">{{ $d->approvedReviews->count() }} ulasan disetujui · ulasan baru tampil setelah dimoderasi admin.</p>
            @forelse ($d->approvedReviews as $review)
                <article class="review">
                    <header>
                        <div class="who"><span class="avatar">{{ \Illuminate\Support\Str::substr($review->user->name, 0, 1) }}</span><div><strong>{{ $review->user->name }}</strong><br><small class="muted">{{ $review->created_at->translatedFormat('d M Y') }}</small></div></div>
                        <span class="stars">{{ str_repeat('★', $review->rating) }}<span style="color:var(--stone)">{{ str_repeat('★', 5 - $review->rating) }}</span></span>
                    </header>
                    <p>“{{ $review->comment }}”</p>
                </article>
            @empty
                <div class="review"><p class="muted">Jadilah yang pertama membagikan pengalaman di {{ $d->name }}.</p></div>
            @endforelse
        </div>

        <div>
            @auth
                @if (auth()->user()->isWisatawan())
                    <form class="review-form" method="POST" action="{{ route('traveler.review.store', $d) }}">
                        @csrf
                        <h3 class="display display-sm" style="margin:0">Beri Review</h3>
                        @if ($myPendingReview)
                            <div class="alert">Review kamu sebelumnya masih <strong>pending</strong> menunggu moderasi admin.</div>
                        @endif
                        <div class="field">
                            <span>Rating (1–5)</span>
                            <div class="rating-input">
                                @for ($i = 5; $i >= 1; $i--)
                                    <input type="radio" id="r{{ $i }}" name="rating" value="{{ $i }}" @checked(old('rating') == $i)><label for="r{{ $i }}" title="{{ $i }} bintang">★</label>
                                @endfor
                            </div>
                            @error('rating')<small class="error-text">{{ $message }}</small>@enderror
                        </div>
                        <label class="field">
                            <span>Komentar</span>
                            <textarea class="textarea boxed" name="comment" maxlength="1000" placeholder="Ceritakan pengalamanmu…">{{ old('comment') }}</textarea>
                            @error('comment')<small class="error-text">{{ $message }}</small>@enderror
                        </label>
                        <button class="btn btn-dark" type="submit">Kirim Review</button>
                        <small class="muted">Review baru berstatus <em>pending</em> sampai disetujui Admin.</small>
                    </form>
                @else
                    <div class="review-form"><p class="muted" style="margin:0">Akun admin tidak dapat memberi review. Kelola ulasan melalui <a href="{{ route('admin.reviews') }}" style="text-decoration:underline">Moderasi Review</a>.</p></div>
                @endif
            @else
                <div class="review-form">
                    <h3 class="display display-sm" style="margin:0">Pernah ke sini?</h3>
                    <p class="muted" style="margin:0">Login sebagai Wisatawan untuk memberi rating, komentar, dan menyimpan favorit.</p>
                    <a class="btn btn-dark" href="{{ route('login') }}">Login untuk Review</a>
                </div>
            @endauth
        </div>
    </div>
</section>

@if ($related->isNotEmpty())
<section class="section">
    <div class="wrap">
        <div class="split-head">
            <h2 class="display display-md" style="margin:0">{{ $d->category->name }} lainnya</h2>
            <a class="link-arrow" href="{{ route('explore', ['kategori' => $d->category->slug]) }}">Lihat kategori <x-icon name="arrow"/></a>
        </div>
        <div class="cards-grid">
            @foreach ($related as $item)<x-destination-card :destination="$item" class="reveal"/>@endforeach
        </div>
    </div>
</section>
@endif
@endsection

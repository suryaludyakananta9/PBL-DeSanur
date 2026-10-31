@extends('layouts.app')
@section('title', 'Beranda')
@section('html_class', 'intro-play')
@section('tone', 'dark')

@php
    $localVideo = file_exists(public_path(config('desanur.hero_video_local'))) ? asset(config('desanur.hero_video_local')) : null;
    $img = config('desanur.page_images');
@endphp

@push('head')
    <link rel="preload" as="image" href="{{ config('desanur.hero_poster') }}">
@endpush

@section('content')
<div class="intro-curtain" aria-hidden="true"></div>

{{-- ================= HERO: video latar Sanur + komposisi dari video referensi ================= --}}
<section class="home-hero" data-tone="dark" data-home-hero>
    <div class="hero-frame">
        <video autoplay muted loop playsinline preload="auto" poster="{{ config('desanur.hero_poster') }}" data-hero-video>
            @if ($localVideo)<source src="{{ $localVideo }}" type="video/mp4">@endif
            <source src="{{ config('desanur.hero_video') }}" type="video/mp4">
            <source src="{{ config('desanur.hero_video_alt') }}" type="video/mp4">
        </video>
    </div>

    <div class="hero-content">
        <h1>
            <span class="split-line" style="--i:0"><span>Temukan Sanur</span></span>
            <span class="split-line" style="--i:1"><span>yang Membawamu</span></span>
            <span class="split-line" style="--i:2"><span><em>Melampaui</em> yang Biasa</span></span>
        </h1>
        <div class="hero-side">
            <p>Destinasi pantai, kuliner, wellness, dan budaya di pesisir timur Bali — dikurasi dan disusun menjadi rencana perjalanan yang sesuai waktu, budget, dan minatmu.</p>
            <div class="hero-actions">
                <span class="btn-pair">
                    <a class="btn btn-light" href="{{ route('planner.index') }}">Mulai Buat Trip</a>
                    <a class="btn btn-light btn-circle" href="{{ route('planner.index') }}" aria-label="Mulai Buat Trip"><x-icon name="arrow-up-right"/></a>
                </span>
                <a class="btn btn-ghost" href="{{ route('explore') }}">Explore Sanur</a>
            </div>
        </div>
    </div>

    <button class="video-toggle" type="button" data-video-toggle aria-label="Jeda video"><x-icon name="pause"/></button>

    <div class="hero-bottom">
        <a class="explore-more" href="#cerita"><span class="ring"><x-icon name="down"/></span> Jelajahi Lebih Jauh</a>
        <div class="hero-proof">
            <div class="faces">
                @foreach ($featured->take(3) as $d)
                    <img src="{{ $d->cover_url }}" alt="" data-fallback>
                @endforeach
            </div>
            <div>
                <strong>{{ $stats['destinations'] }}+ Destinasi</strong>
                <small>{{ $stats['categories'] }} kategori · kawasan Sanur</small>
            </div>
        </div>
        <div class="hero-meta-line">Rekomendasi rule-based · Trip Planner 3 jam, 5 jam, 1 hari</div>
    </div>
</section>

{{-- ================= SKY: halaman ala AYANA (label, judul serif, tagline, puisi) ================= --}}
<section class="sky-section" id="cerita" data-tone="dark">
    <img class="sky-img" src="{{ $img['sky'] }}" alt="" loading="lazy" data-fallback>
    <span class="eyebrow reveal">DESA SANUR</span>
    <h2 class="display display-xl reveal reveal-d1">SANUR</h2>
    <p class="tagline reveal reveal-d2" style="margin:0">Ketenangan di Tepian Timur Bali</p>
    <div style="margin-top:44px" class="reveal reveal-d2"><x-ornament/></div>
    <div class="poem">
        <p class="reveal">Sanur, tempat pagi pertama menyapa Bali dengan tenang,</p>
        <p class="reveal reveal-d1">ombak berbisik di balik karang, jukung nelayan berlayar pulang.</p>
        <p class="reveal reveal-d2">Pura, pasar, dan pantai berpadu dalam satu langkah yang indah,</p>
        <p class="reveal reveal-d3">di tepian timur yang hangat, setiap perjalanan menjadi kisah.</p>
    </div>
</section>

{{-- ================= KATEGORI ================= --}}
<section class="section">
    <div class="wrap">
        <div class="section-head">
            <span class="eyebrow reveal">Explore Sanur</span>
            <h2 class="display display-lg reveal reveal-d1" style="margin:0">Lima Cara Menikmati Sanur</h2>
            <p class="lede muted reveal reveal-d2">Pilih suasana yang kamu cari — setiap kategori menyimpan destinasi yang sudah dikurasi untuk kawasan Sanur.</p>
        </div>
        <div class="cat-accordion reveal">
            @foreach ($categories as $i => $c)
                <a class="cat-panel" href="{{ route('explore', ['kategori' => $c->slug]) }}">
                    <img src="{{ config('desanur.category_images.'.$c->slug) }}" alt="{{ $c->name }}" loading="lazy" data-fallback>
                    <span class="cat-num">0{{ $i + 1 }}</span>
                    <div class="cat-body">
                        <x-icon :name="$c->icon" class="cat-icon"/>
                        <span class="cat-count">{{ $c->destinations_count }} destinasi</span>
                        <h3>{{ $c->name }}</h3>
                        <p>{{ $c->description }}</p>
                    </div>
                </a>
            @endforeach
        </div>
    </div>
</section>

{{-- ================= DESTINASI UNGGULAN ================= --}}
<section class="section section-sand">
    <div class="wrap">
        <div class="split-head">
            <div class="section-head left" style="margin:0">
                <span class="eyebrow reveal">Destinasi Unggulan</span>
                <h2 class="display display-lg reveal reveal-d1" style="margin:0">Pilihan untuk<br><em>Cerita Barumu</em></h2>
            </div>
            <div style="display:flex;gap:20px;align-items:center;flex-wrap:wrap">
                <a class="link-arrow" href="{{ route('explore') }}">Lihat semua destinasi <x-icon name="arrow"/></a>
                <div class="rail-nav">
                    <button type="button" data-rail-prev="featured" aria-label="Sebelumnya"><x-icon name="arrow-left"/></button>
                    <button type="button" data-rail-next="featured" aria-label="Berikutnya"><x-icon name="arrow"/></button>
                </div>
            </div>
        </div>
        <div class="rail" data-rail="featured">
            @foreach ($featured as $destination)
                <x-destination-card :destination="$destination" class="reveal"/>
            @endforeach
        </div>
    </div>
</section>

{{-- ================= TRIP PLANNER TEASER ================= --}}
<section class="section section-ink" data-tone="dark">
    <div class="wrap planner-teaser">
        <div>
            <span class="eyebrow reveal" style="color:var(--brass-2)">Trip Planner</span>
            <h2 class="display display-lg reveal reveal-d1" style="margin:16px 0 0">Rancang Hari<br><em>Sempurnamu</em> di Sanur</h2>
            <p class="lede reveal reveal-d2" style="color:rgba(255,255,255,.78);margin:24px 0 0">Pilih durasi, budget, dan minat. DeSanur menyusun urutan kunjungan lengkap dengan peta: marker bernomor, garis penghubung, lokasimu secara realtime, dan tombol “Buka di Google Maps”.</p>
            <div class="durations reveal reveal-d3">
                @foreach (config('desanur.durations') as $key => $d)
                    <a href="{{ route('planner.index', ['durasi' => $key]) }}">
                        <strong>{{ $d['label'] }}</strong>
                        <small>maks. {{ $d['max_stops'] }} destinasi</small>
                    </a>
                @endforeach
            </div>
            <a class="btn btn-light reveal reveal-d4" href="{{ route('planner.index') }}">Mulai Buat Trip <x-icon name="arrow"/></a>
        </div>
        <div class="route-art reveal reveal-d2" aria-hidden="true">
            <img src="{{ $img['teaser'] }}" alt="" loading="lazy" data-fallback>
            <svg viewBox="0 0 400 400" fill="none">
                <path d="M86 70 L172 150 L130 252 L292 318" stroke="rgba(255,255,255,.25)" stroke-width="10" stroke-linecap="round" stroke-linejoin="round"/>
                <path class="route-path" d="M86 70 L172 150 L130 252 L292 318" stroke="#c9ab7c" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M300 60 L86 70" stroke="#4a93f0" stroke-width="2.5" stroke-dasharray="4 8"/>
                <g class="pin"><circle class="pulse" cx="300" cy="60" r="10" fill="#4a93f0"/><circle cx="300" cy="60" r="8" fill="#2f7de1" stroke="#fff" stroke-width="3"/></g>
                @foreach ([[86, 70], [172, 150], [130, 252], [292, 318]] as $i => [$x, $y])
                    <g class="pin"><circle cx="{{ $x }}" cy="{{ $y }}" r="17" fill="#13201f" stroke="#fff" stroke-width="3"/><text x="{{ $x }}" y="{{ $y + 5 }}" text-anchor="middle" fill="#fff" font-family="Jost" font-size="14">{{ $i + 1 }}</text></g>
                @endforeach
                <text x="312" y="50" fill="#fff" font-family="Jost" font-size="12" letter-spacing="1.5">LOKASIMU</text>
            </svg>
        </div>
    </div>
</section>

{{-- ================= KULINER & EVENT (informasi kuliner lokal dan event) ================= --}}
<section class="section">
    <div class="wrap">
        <div class="section-head">
            <span class="eyebrow reveal">Rasa &amp; Tradisi</span>
            <h2 class="display display-lg reveal reveal-d1" style="margin:0">Kuliner Lokal &amp; Event</h2>
            <p class="lede muted reveal reveal-d2">Dari warung legendaris hingga festival desa dan upacara di tepi laut.</p>
        </div>
        <div class="list-cols">
            @foreach ([['Kuliner', $kuliner, 'kuliner', 'bowl'], ['Event dan Aktivitas Lokal', $events, 'event-dan-aktivitas-lokal', 'kite']] as [$label, $items, $slug, $icon])
                <div class="reveal">
                    <div style="display:flex;justify-content:space-between;align-items:baseline;margin-bottom:18px">
                        <h3 class="display display-sm" style="margin:0"><x-icon :name="$icon" style="color:var(--brass);font-size:.8em"/> {{ $label }}</h3>
                        <a class="link-arrow" href="{{ route('explore', ['kategori' => $slug]) }}">Semua <x-icon name="arrow"/></a>
                    </div>
                    <div class="mini-list">
                        @foreach ($items as $d)
                            <a class="mini-item" href="{{ route('destination.detail', $d->slug) }}">
                                <img src="{{ $d->cover_url }}" alt="{{ $d->name }}" loading="lazy" data-fallback>
                                <div>
                                    <h4>{{ $d->name }}</h4>
                                    <small><x-icon name="{{ $slug === 'kuliner' ? 'wallet' : 'calendar' }}"/> {{ $slug === 'kuliner' ? $d->price_label : $d->opening_hours }}</small>
                                </div>
                                <span class="go"><x-icon name="arrow-up-right"/></span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- ================= PENUTUP ================= --}}
<section class="closing" data-tone="dark">
    <img src="{{ $img['closing'] }}" alt="Senja di Pantai Sanur" loading="lazy" data-fallback>
    <div class="wrap" style="display:grid;justify-items:center;gap:22px">
        <x-ornament class="reveal"/>
        <h2 class="display display-lg reveal reveal-d1" style="margin:0">Satu hari, banyak cerita.</h2>
        <p class="tagline reveal reveal-d2" style="margin:0">Biarkan DeSanur menyusun langkah pertamamu.</p>
        <div class="reveal reveal-d3" style="display:flex;gap:12px;flex-wrap:wrap;justify-content:center">
            <a class="btn btn-light" href="{{ route('planner.index') }}">Mulai Buat Trip</a>
            <a class="btn btn-ghost" href="{{ route('recommendation') }}">Dapatkan Rekomendasi</a>
        </div>
    </div>
</section>
@endsection

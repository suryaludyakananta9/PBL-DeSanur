<!DOCTYPE html>
<html lang="id" class="@yield('html_class')">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@hasSection('title')@yield('title') · @endif DeSanur — Eksplorasi Wisata Sanur</title>
    <meta name="description" content="@yield('description', 'DeSanur: sistem informasi rekomendasi dan eksplorasi wisata kawasan Sanur, Bali. Explore, rekomendasi rule-based, dan Trip Planner.')">
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,500;0,600;1,400;1,500&family=Jost:wght@300;400;500&display=swap" rel="stylesheet">
    <script>
        /* Gambar eksternal gagal dimuat -> pakai foto lokal (dipasang sedini mungkin) */
        document.addEventListener('error', function (e) {
            var t = e.target;
            if (t && t.tagName === 'IMG' && t.hasAttribute('data-fallback') && !t.dataset.failed) { t.dataset.failed = '1'; t.src = '{{ asset(config('desanur.fallback_image')) }}'; }
        }, true);
    </script>
    @stack('head')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="@yield('body_class')" data-tone="light">
@include('partials.icons')

@php
    $nav = [
        ['home', 'Beranda', ['home']],
        ['explore', 'Explore Sanur', ['explore']],
        ['search', 'Cari & Filter', ['search']],
        ['recommendation', 'Rekomendasi', ['recommendation']],
        ['planner.index', 'Trip Planner', ['planner.*']],
    ];
    $user = auth()->user();
@endphp

<header class="site-header {{ trim($__env->yieldContent('header_class')) }}" data-header>
    <div class="header-grid">
        <a class="brand" href="{{ route('home') }}" aria-label="DeSanur — Beranda">
            @include('partials.logo')
            <span class="brand-word">DESANUR</span>
        </a>

        <div class="header-main">
            <span class="region-label">SANUR</span>
            <nav class="main-nav" aria-label="Navigasi utama">
                @foreach ($nav as [$route, $label, $patterns])
                    <a href="{{ route($route) }}" @class(['active' => request()->routeIs(...$patterns)])>{{ $label }}</a>
                @endforeach
            </nav>
            <div class="sub-nav">
                @auth
                    @if ($user->isAdmin())
                        <a href="{{ route('admin.dashboard') }}">Dashboard Admin</a>
                    @else
                        <a href="{{ route('traveler.favorites') }}" @class(['active' => request()->routeIs('traveler.favorites')])>Favorit</a>
                        <a href="{{ route('traveler.itineraries') }}" @class(['active' => request()->routeIs('traveler.itinerar*')])>Itinerary Saya</a>
                        <a href="{{ route('traveler.profile') }}" @class(['active' => request()->routeIs('traveler.profile')])>Profil</a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit">Logout</button></form>
                @else
                    <a href="{{ route('login') }}">Login</a>
                    <a href="{{ route('register') }}">Registrasi</a>
                @endauth
            </div>
        </div>

        <div class="header-cta">
            <a href="{{ route('planner.index') }}">Mulai Trip</a>
            <span class="dot" aria-hidden="true"></span>
            <button class="menu-toggle" type="button" aria-label="Buka menu" data-menu-open><x-icon name="menu"/></button>
        </div>
    </div>

    @hasSection('subbar')
        <div class="subbar">@yield('subbar')</div>
    @endif
</header>

{{-- Menu layar penuh (mobile) --}}
<div class="menu-overlay" data-menu aria-hidden="true">
    <div class="menu-top">
        <a class="brand" href="{{ route('home') }}">@include('partials.logo')<span class="brand-word">DESANUR</span></a>
        <button class="menu-toggle" style="display:block" type="button" aria-label="Tutup menu" data-menu-close><x-icon name="close"/></button>
    </div>
    <nav>
        @foreach ($nav as [$route, $label])
            <a href="{{ route($route) }}">{{ $label }}</a>
        @endforeach
    </nav>
    <div class="menu-foot">
        @auth
            @if ($user->isAdmin())
                <a href="{{ route('admin.dashboard') }}">Dashboard Admin</a>
            @else
                <a href="{{ route('traveler.favorites') }}">Favorit</a>
                <a href="{{ route('traveler.itineraries') }}">Itinerary Saya</a>
                <a href="{{ route('traveler.profile') }}">Profil</a>
            @endif
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn-text" type="submit">Logout</button></form>
        @else
            <a href="{{ route('login') }}">Login</a>
            <a href="{{ route('register') }}">Registrasi</a>
        @endauth
    </div>
</div>

<main id="main">
    @yield('content')
</main>

@unless (View::hasSection('no_footer'))
<footer class="site-footer" data-tone="dark">
    <div class="wrap">
        <div class="footer-top">
            <div class="footer-brand">
                <div class="display">DeSanur</div>
                <p>Sistem informasi rekomendasi dan eksplorasi wisata kawasan Sanur, Bali — dari pantai yang tenang hingga cerita budaya pesisir timur.</p>
                <p style="font-size:13px;opacity:.7">Harga, jam operasional, dan koordinat bersifat estimasi kecuali bertanda <em>terverifikasi</em>. Selalu cek sumber resmi sebelum berkunjung.</p>
            </div>
            <div>
                <h4>Jelajahi</h4>
                @foreach ($nav as [$route, $label])
                    <a href="{{ route($route) }}">{{ $label }}</a>
                @endforeach
            </div>
            <div>
                <h4>Kategori</h4>
                @foreach (\App\Models\Category::orderBy('id')->get(['name', 'slug']) as $c)
                    <a href="{{ route('explore', ['kategori' => $c->slug]) }}">{{ $c->name }}</a>
                @endforeach
            </div>
            <div>
                <h4>Akun</h4>
                @auth
                    @if ($user->isAdmin())
                        <a href="{{ route('admin.dashboard') }}">Dashboard Admin</a>
                    @else
                        <a href="{{ route('traveler.favorites') }}">Favorit</a>
                        <a href="{{ route('traveler.itineraries') }}">Itinerary Saya</a>
                        <a href="{{ route('traveler.profile') }}">Profil</a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn-text" style="color:inherit;opacity:.82" type="submit">Logout</button></form>
                @else
                    <a href="{{ route('login') }}">Login</a>
                    <a href="{{ route('register') }}">Registrasi</a>
                @endauth
            </div>
        </div>
        <div class="footer-bottom">
            <span>© {{ date('Y') }} DeSanur · PBL Teknologi Rekayasa Perangkat Lunak, Politeknik Negeri Bali</span>
            <span>Peta © OpenStreetMap contributors · Foto: Pexels &amp; Wikimedia Commons</span>
        </div>
    </div>
</footer>
@endunless

@unless (View::hasSection('no_fab'))
    <livewire:public.planner.trip-pick-counter />
@endunless

<div class="toast-stack" data-toasts>
    @foreach (['success' => 'check', 'error' => 'info'] as $type => $icon)
        @if (session($type))
            <div class="toast {{ $type === 'error' ? 'error' : '' }}" data-autohide><x-icon :name="$icon"/>{{ session($type) }}</div>
        @endif
    @endforeach
</div>

@stack('scripts')
</body>
</html>

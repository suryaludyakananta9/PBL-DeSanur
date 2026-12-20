<!DOCTYPE html>
{{-- lang = bahasa yang sedang tampil: id / en (asli) atau kode bahasa Google Translate --}}
<html lang="{{ $desanurLang['target'] ?? app()->getLocale() }}" class="@yield('html_class')" data-locale="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @include('partials.translate-head')
    <title>@hasSection('title')@yield('title') · @endif DeSanur · {{ __('Eksplorasi Wisata Sanur') }}</title>
    <meta name="description" content="{{ trim($__env->yieldContent('description')) ?: __('DeSanur: sistem informasi rekomendasi dan eksplorasi wisata kawasan Sanur, Bali. Explore, rekomendasi rule-based, dan Trip Planner.') }}">
    {{-- Pratinjau tautan (WhatsApp, LinkedIn, Telegram, X, Facebook): Open Graph + Twitter Card --}}
    @php
        $ogPageTitle = trim($__env->yieldContent('title'));
        $ogTitle = $ogPageTitle !== '' && ! request()->routeIs('home') ? $ogPageTitle.' · DeSanur' : 'DeSanur · '.__('Eksplorasi Wisata Sanur');
        $ogDescription = trim($__env->yieldContent('description')) ?: __('DeSanur: sistem informasi rekomendasi dan eksplorasi wisata kawasan Sanur, Bali. Explore, rekomendasi rule-based, dan Trip Planner.');
        $ogCustomImage = trim($__env->yieldContent('og_image'));
        $ogDefaultImage = asset('images/og-desanur.jpg');
        $ogImage = $ogCustomImage !== '' ? $ogCustomImage : $ogDefaultImage;
        $ogUrl = url()->current();
        $ldJson = json_encode(['@context' => 'https://schema.org', '@type' => 'WebSite', 'name' => 'DeSanur', 'alternateName' => __('Eksplorasi Wisata Sanur'), 'url' => url('/'), 'inLanguage' => app()->getLocale()], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG);
    @endphp
    <link rel="canonical" href="{{ $ogUrl }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="DeSanur">
    <meta property="og:locale" content="{{ app()->isLocale('en') ? 'en_US' : 'id_ID' }}">
    <meta property="og:locale:alternate" content="{{ app()->isLocale('en') ? 'id_ID' : 'en_US' }}">
    <meta property="og:url" content="{{ $ogUrl }}">
    <meta property="og:title" content="{{ $ogTitle }}">
    <meta property="og:description" content="{{ $ogDescription }}">
    <meta property="og:image" content="{{ $ogImage }}">
    <meta property="og:image:secure_url" content="{{ $ogImage }}">
    @if ($ogImage === $ogDefaultImage)
        <meta property="og:image:type" content="image/jpeg">
        <meta property="og:image:width" content="1200">
        <meta property="og:image:height" content="630">
    @endif
    <meta property="og:image:alt" content="{{ $ogTitle }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $ogTitle }}">
    <meta name="twitter:description" content="{{ $ogDescription }}">
    <meta name="twitter:image" content="{{ $ogImage }}">
    <meta name="application-name" content="DeSanur">
    <meta name="author" content="Tim PBL DeSanur · Politeknik Negeri Bali">
    <meta name="theme-color" content="#2a2420">
    <script type="application/ld+json" nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">{!! $ldJson !!}</script>
    @include('partials/favicon')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,500;0,600;1,400;1,500&family=Jost:wght@300;400;500&display=swap" rel="stylesheet">
    <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
        /* Gambar eksternal gagal dimuat -> pakai foto lokal (dipasang sedini mungkin) */
        document.addEventListener('error', function (e) {
            var t = e.target;
            if (t && t.tagName === 'IMG' && t.hasAttribute('data-fallback') && !t.dataset.failed) { t.dataset.failed = '1'; t.src = t.dataset.fallbackSrc || '{{ asset(config('desanur.fallback_image')) }}'; }
        }, true);
    </script>
    @stack('head')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="@yield('body_class')" data-tone="light">
@include('partials.icons')

@php
    $nav = [
        ['home', __('Beranda'), ['home']],
        ['explore', __('Explore Sanur'), ['explore']],
        ['search', __('Cari & Filter'), ['search']],
        ['recommendation', __('Rekomendasi'), ['recommendation']],
        ['planner.index', __('Trip Planner'), ['planner.*']],
    ];
    $user = auth()->user();
    // Menu akun (Opsi C): jumlah favorit, itinerary, dan itinerary baru untuk notifikasi di avatar.
    $account = null;
    if ($user) {
        $account = [
            'initial' => mb_strtoupper(mb_substr(trim((string) $user->name) ?: 'D', 0, 1)),
            'first' => \Illuminate\Support\Str::limit(\Illuminate\Support\Str::before(trim((string) $user->name).' ', ' '), 14, '…'),
            'admin' => $user->isAdmin(),
        ];
        if (! $account['admin']) {
            $account['fav'] = $user->favorites()->whereHas('destination', fn ($q) => $q->published())->count();
            $account['itin'] = $user->itineraries()->count();
            $account['new'] = \App\Support\ItineraryBadge::unseen($user);
        }
    }
    $newItin = $account['new'] ?? 0;
@endphp

<header class="site-header {{ trim($__env->yieldContent('header_class')) }}" data-header>
    <div class="header-grid">
        <a class="brand notranslate" translate="no" href="{{ route('home') }}" aria-label="{{ __('DeSanur, Beranda') }}">
            @include('partials.logo')
            <span class="brand-word">DESANUR</span>
        </a>

        <div class="header-main">
            <span class="region-label">SANUR</span>
            <nav class="main-nav" aria-label="{{ __('Navigasi utama') }}">
                @foreach ($nav as [$route, $label, $patterns])
                    <a href="{{ route($route) }}" @class(['active' => request()->routeIs(...$patterns)])>{{ $label }}</a>
                @endforeach
            </nav>
            <div class="sub-nav">
                <x-lang-picker variant="header"/>
                @if ($account)
                    {{-- Menu akun: satu tombol avatar + nama, kartu menu terbuka saat diklik --}}
                    <div class="account" data-account>
                        <button type="button" class="account-btn" data-account-toggle aria-haspopup="true" aria-expanded="false" aria-controls="account-menu">
                            <span class="account-avatar notranslate" translate="no" aria-hidden="true">{{ $account['initial'] }}
                                @if ($newItin > 0)<span class="account-badge" data-account-badge>{{ $newItin > 9 ? '9+' : $newItin }}</span>@endif
                            </span>
                            <span class="account-meta">
                                <small>{{ $account['admin'] ? 'Admin' : __('Wisatawan') }}</small>
                                <strong class="notranslate" translate="no">{{ $account['first'] }}</strong>
                            </span>
                            <x-icon name="chev-down" class="account-chev"/>
                            <span class="sr-only">{{ __('Menu akun') }}@if ($newItin > 0), {{ trans_choice(':count itinerary baru', $newItin) }}@endif</span>
                        </button>
                        <div class="account-menu" id="account-menu" data-account-menu hidden>
                            <div class="account-head">
                                <span class="account-avatar is-lg notranslate" translate="no" aria-hidden="true">{{ $account['initial'] }}</span>
                                <span><strong class="notranslate" translate="no">{{ $user->name }}</strong><small class="notranslate" translate="no">{{ $user->email }}</small></span>
                            </div>
                            @if ($account['admin'])
                                <a class="account-item" href="{{ route('admin.dashboard') }}">
                                    <span class="ic"><x-icon name="grid"/></span>
                                    <span>{{ __('Dashboard Admin') }}<small>{{ __('Kelola destinasi, kategori, dan review') }}</small></span>
                                </a>
                            @else
                                <a @class(['account-item', 'active' => request()->routeIs('traveler.favorites')]) href="{{ route('traveler.favorites') }}">
                                    <span class="ic"><x-icon name="heart"/></span>
                                    <span>{{ __('Favorit') }}<small>{{ __('Destinasi yang kamu simpan') }}</small></span>
                                    @if ($account['fav'] > 0)<span class="count">{{ $account['fav'] }}</span>@endif
                                </a>
                                <a @class(['account-item', 'active' => request()->routeIs('traveler.itinerar*')]) href="{{ route('traveler.itineraries') }}">
                                    <span class="ic"><x-icon name="route"/></span>
                                    <span>{{ __('Itinerary Saya') }}<small>{{ __('Rencana perjalanan tersimpan') }}</small></span>
                                    @if ($newItin > 0)
                                        <span class="count is-new">{{ __(':count baru', ['count' => $newItin]) }}</span>
                                    @elseif ($account['itin'] > 0)
                                        <span class="count">{{ $account['itin'] }}</span>
                                    @endif
                                </a>
                                <a @class(['account-item', 'active' => request()->routeIs('traveler.profile')]) href="{{ route('traveler.profile') }}">
                                    <span class="ic"><x-icon name="user"/></span>
                                    <span>{{ __('Profil') }}<small>{{ __('Nama, email, dan kata sandi') }}</small></span>
                                </a>
                            @endif
                            <form method="POST" action="{{ route('logout') }}">@csrf
                                <button class="account-item is-logout" type="submit"><span class="ic"><x-icon name="logout"/></span><span>Logout</span></button>
                            </form>
                        </div>
                    </div>
                @else
                    <a class="account-link" href="{{ route('login') }}">Login</a>
                    <a class="account-cta" href="{{ route('register') }}">{{ __('Registrasi') }}</a>
                @endif
            </div>
        </div>

        <div class="header-cta">
            <a class="cta-trip" href="{{ route('planner.index') }}" aria-label="{{ __('Mulai Trip Planner') }}">
                <span class="cta-label"><span>{{ __('Mulai Trip') }}</span></span>
                <span class="play-btn" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M6.5 3.8v16.4l14-8.2z"/></svg>
                </span>
            </a>
            <button class="menu-toggle" type="button" aria-label="{{ __('Buka menu') }}" data-menu-open><x-icon name="menu"/>@if ($newItin > 0)<span class="menu-dot" aria-hidden="true">{{ $newItin > 9 ? '9+' : $newItin }}</span>@endif</button>
        </div>
    </div>

    @hasSection('subbar')
        <div class="subbar">@yield('subbar')</div>
    @endif
</header>

{{-- Menu layar penuh (mobile) --}}
<div class="menu-overlay" data-menu aria-hidden="true">
    <div class="menu-top">
        <a class="brand notranslate" translate="no" href="{{ route('home') }}">@include('partials.logo')<span class="brand-word">DESANUR</span></a>
        <button class="menu-toggle" style="display:block" type="button" aria-label="{{ __('Tutup menu') }}" data-menu-close><x-icon name="close"/></button>
    </div>
    <nav>
        @foreach ($nav as [$route, $label])
            <a href="{{ route($route) }}">{{ $label }}</a>
        @endforeach
    </nav>
    <div class="menu-foot">
        @auth
            @if ($user->isAdmin())
                <a href="{{ route('admin.dashboard') }}">{{ __('Dashboard Admin') }}</a>
            @else
                <a href="{{ route('traveler.favorites') }}">{{ __('Favorit') }}</a>
                <a href="{{ route('traveler.itineraries') }}">{{ __('Itinerary Saya') }}@if ($newItin > 0) <span class="menu-new">{{ __(':count baru', ['count' => $newItin]) }}</span>@endif</a>
                <a href="{{ route('traveler.profile') }}">{{ __('Profil') }}</a>
            @endif
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn-text" type="submit">Logout</button></form>
        @else
            <a href="{{ route('login') }}">Login</a>
            <a href="{{ route('register') }}">{{ __('Registrasi') }}</a>
        @endauth
        <x-lang-picker variant="menu"/>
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
                <div class="display notranslate" translate="no">DeSanur</div>
                <p>{{ __('Sistem informasi rekomendasi dan eksplorasi wisata kawasan Sanur, Bali, dari pantai yang tenang hingga cerita budaya pesisir timur.') }}</p>
                <p style="font-size:13px;opacity:.7">{!! __('Harga, jam operasional, dan koordinat bersifat estimasi kecuali bertanda :tag. Selalu cek sumber resmi sebelum berkunjung.', ['tag' => '<em>'.e(__('terverifikasi')).'</em>']) !!}</p>
            </div>
            <div>
                <h4>{{ __('Jelajahi') }}</h4>
                @foreach ($nav as [$route, $label])
                    <a href="{{ route($route) }}">{{ $label }}</a>
                @endforeach
            </div>
            <div>
                <h4>{{ __('Kategori') }}</h4>
                @foreach (\App\Models\Category::orderBy('id')->get(['name', 'slug']) as $c)
                    <a href="{{ route('explore', ['kategori' => $c->slug]) }}">{{ $c->display_name }}</a>
                @endforeach
            </div>
            <div>
                <h4>{{ __('Akun') }}</h4>
                @auth
                    @if ($user->isAdmin())
                        <a href="{{ route('admin.dashboard') }}">{{ __('Dashboard Admin') }}</a>
                    @else
                        <a href="{{ route('traveler.favorites') }}">{{ __('Favorit') }}</a>
                        <a href="{{ route('traveler.itineraries') }}">{{ __('Itinerary Saya') }}</a>
                        <a href="{{ route('traveler.profile') }}">{{ __('Profil') }}</a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn-text" style="color:inherit;opacity:.82" type="submit">Logout</button></form>
                @else
                    <a href="{{ route('login') }}">Login</a>
                    <a href="{{ route('register') }}">{{ __('Registrasi') }}</a>
                @endauth
            </div>
        </div>
        <div class="footer-bottom">
            <span>© {{ date('Y') }} DeSanur · {{ __('PBL Teknologi Rekayasa Perangkat Lunak, Politeknik Negeri Bali') }}</span>
            <span>{{ __('Peta © OpenStreetMap contributors · Latar: Pexels · Foto destinasi: Wikimedia Commons & tim DeSanur') }}</span>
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
    {{-- Kesalahan validasi yang tidak memiliki tempat tampil di form (mis. daftar destinasi itinerary) --}}
    @php($formError = collect($errors->getMessages())->except(['name', 'email', 'password', 'password_confirmation', 'current_password', 'title', 'rating', 'comment', 'budget', 'priceMin', 'priceMax', 'q'])->flatten()->first())
    @if ($formError && ! request()->routeIs('planner.index'))
        <div class="toast error" data-autohide><x-icon name="info"/>{{ $formError }}</div>
    @endif
</div>

@include('partials.translate-foot')
@stack('scripts')
</body>
</html>

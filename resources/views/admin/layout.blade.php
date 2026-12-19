<!DOCTYPE html>
<html lang="{{ $desanurLang['target'] ?? app()->getLocale() }}" data-locale="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @include('partials.favicon')
    @include('partials.translate-head')
    <title>@yield('title', __('Dashboard')) · {{ __('Admin DeSanur') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;1,400&family=Jost:wght@300;400;500&display=swap" rel="stylesheet">
    <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
        /* Gambar eksternal gagal dimuat -> pakai foto lokal (dipasang sedini mungkin) */
        document.addEventListener('error', function (e) {
            var t = e.target;
            if (t && t.tagName === 'IMG' && t.hasAttribute('data-fallback') && !t.dataset.failed) { t.dataset.failed = '1'; t.src = '{{ asset(config('desanur.fallback_image')) }}'; }
        }, true);
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="admin-body">
@include('partials.icons')
@php
    $pending = \App\Models\Review::where('status', 'pending')->count();
    $menu = [
        ['admin.dashboard', __('Dashboard'), 'grid', ['admin.dashboard'], null],
        ['admin.destinations', __('Kelola Destinasi'), 'pin', ['admin.destinations', 'admin.destinations.*'], null],
        ['admin.categories', __('Kelola Kategori'), 'layers', ['admin.categories'], null],
        ['admin.event-kuliner', __('Kelola Event & Kuliner'), 'kite', ['admin.event-kuliner'], null],
        ['admin.reviews', __('Moderasi Review'), 'chat', ['admin.reviews'], $pending ?: null],
    ];
@endphp
<div class="admin-mobilebar">
    <button type="button" data-admin-menu aria-label="{{ __('Menu') }}"><x-icon name="menu"/></button>
    <strong class="notranslate" translate="no" style="letter-spacing:.3em;font-weight:400">DESANUR</strong>
    <a href="{{ route('home') }}" aria-label="{{ __('Lihat situs') }}"><x-icon name="arrow-up-right"/></a>
</div>
<div class="admin-shell">
    <aside class="admin-side" data-admin-side>
        <a class="brand notranslate" translate="no" href="{{ route('admin.dashboard') }}">@include('partials.logo')<span class="brand-word">DESANUR</span></a>
        <nav>
            @foreach ($menu as [$route, $label, $icon, $patterns, $count])
                <a href="{{ route($route) }}" @class(['active' => request()->routeIs(...$patterns)])><x-icon :name="$icon"/> {{ $label }} @if ($count)<span class="count">{{ $count }}</span>@endif</a>
            @endforeach
        </nav>
        <div class="side-foot">
            <x-lang-picker variant="admin"/>
            <a href="{{ route('home') }}" target="_blank" rel="noopener noreferrer" style="display:flex;gap:8px;align-items:center;opacity:.8"><x-icon name="arrow-up-right"/> {{ __('Lihat situs publik') }}</a>
            <span style="opacity:.6;font-size:13px">{{ auth()->user()->name }} · Admin</span>
            <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" style="width:100%"><x-icon name="logout"/> Logout</button></form>
        </div>
    </aside>
    <main class="admin-main">
        @yield('content')
    </main>
</div>
<div class="toast-stack" data-toasts>
    @if (session('success'))<div class="toast" data-autohide><x-icon name="check"/>{{ session('success') }}</div>@endif
    @if (session('error'))<div class="toast error" data-autohide><x-icon name="info"/>{{ session('error') }}</div>@endif
    @if ($errors->any())<div class="toast error" data-autohide><x-icon name="info"/>{{ $errors->first() }}</div>@endif
</div>
@include('partials.translate-foot')
@stack('scripts')
</body>
</html>

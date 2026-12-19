@php($desanurLang ??= \App\Support\Locale::boot(request()))
<!DOCTYPE html>
<html lang="{{ $desanurLang['target'] ?? app()->getLocale() }}" data-locale="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('code') · DeSanur</title>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;1,400&family=Jost:wght@300;400;500&display=swap" rel="stylesheet">
    @include('partials.translate-head')
    <style>
        :root { --ink: #13201f; --paper: #faf7f1; --brass: #a88658; --muted: #6c716d; }
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 32px 16px; background: var(--paper); color: var(--ink); font: 400 16px/1.6 'Jost', 'Helvetica Neue', Arial, sans-serif; }
        main { max-width: 520px; text-align: center; }
        .brand { letter-spacing: .42em; font-size: 13px; color: var(--muted); }
        .code { margin: 28px 0 0; font: 400 clamp(64px, 14vw, 112px)/1 'Cormorant Garamond', 'Times New Roman', serif; color: var(--brass); }
        h1 { margin: 8px 0 12px; font: 400 clamp(26px, 5vw, 34px)/1.2 'Cormorant Garamond', 'Times New Roman', serif; }
        p { margin: 0 0 28px; color: var(--muted); }
        .actions { display: flex; flex-wrap: wrap; gap: 12px; justify-content: center; }
        a.btn { display: inline-block; padding: 12px 24px; border-radius: 999px; border: 1px solid var(--ink); color: var(--ink); text-decoration: none; font-size: 14px; letter-spacing: .04em; }
        a.btn.primary { background: var(--ink); color: var(--paper); }
        .gt-widget { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); }
        body { top: 0 !important; }
        .skiptranslate iframe, #goog-gt-tt, .goog-te-banner-frame { display: none !important; }
    </style>
</head>
<body>
<main>
    <div class="brand notranslate" translate="no">DESANUR</div>
    <div class="code">@yield('code')</div>
    <h1>@yield('heading')</h1>
    <p>@yield('message')</p>
    <div class="actions">
        @yield('actions')
        <a class="btn primary" href="{{ url('/') }}">{{ __('Kembali ke Beranda') }}</a>
    </div>
</main>
@include('partials.translate-foot')
</body>
</html>

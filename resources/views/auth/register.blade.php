@extends('layouts.app')
@section('title', __('Registrasi'))
@section('tone', 'dark')
@section('no_footer', true)
@section('content')
<section class="auth-page" data-tone="dark">
    <img src="{{ \App\Support\Media::url(config('desanur.page_images.auth')) }}" alt="" data-fallback>
    <div class="auth-copy">
        <span class="eyebrow">{{ __('BERGABUNG') }}</span>
        <h1 class="display display-lg" style="margin:0">{{ __('Mulai kisahmu di Sanur.') }}</h1>
        <p class="tagline" style="margin:0">{{ __('Akun Wisatawan gratis untuk menyimpan favorit, review, dan itinerary.') }}</p>
    </div>
    <form class="auth-card" method="POST" action="{{ route('register.post') }}">
        @csrf
        <div>
            <span class="eyebrow" style="color:var(--brass)">{{ __('Registrasi') }}</span>
            <h2 class="display display-sm" style="margin-top:10px">{{ __('Buat akun Wisatawan') }}</h2>
        </div>
        @if (session()->has(\App\Http\Controllers\TripPlannerController::PENDING))
            <div class="alert">{{ __('Kriteria Trip Planner-mu sudah tersimpan. Buat akun lalu login, dan trip langsung disusun.') }}</div>
        @endif
        <label class="field"><span>{{ __('Nama') }}</span><input class="input" name="name" value="{{ old('name') }}" minlength="2" maxlength="100" required autofocus autocomplete="name">@error('name')<small class="error-text">{{ $message }}</small>@enderror</label>
        <label class="field"><span>Email</span><input class="input" type="email" name="email" value="{{ old('email') }}" maxlength="150" required>@error('email')<small class="error-text">{{ $message }}</small>@enderror</label>
        <label class="field"><span>{{ __('Password (min. 8 karakter)') }}</span><input class="input" type="password" name="password" minlength="8" maxlength="64" required autocomplete="new-password">@error('password')<small class="error-text">{{ $message }}</small>@enderror</label>
        <label class="field"><span>{{ __('Konfirmasi password') }}</span><input class="input" type="password" name="password_confirmation" minlength="8" maxlength="64" required autocomplete="new-password">@error('password_confirmation')<small class="error-text">{{ $message }}</small>@enderror</label>
        <button class="btn btn-dark btn-block" type="submit">{{ __('Buat Akun') }} <x-icon name="arrow"/></button>
        <p class="muted" style="margin:0;text-align:center">{{ __('Sudah punya akun?') }} <a href="{{ route('login') }}" style="color:var(--ink);text-decoration:underline">Login</a></p>
    </form>
</section>
@endsection

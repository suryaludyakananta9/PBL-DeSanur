@extends('layouts.app')
@section('title', 'Registrasi')
@section('tone', 'dark')
@section('no_footer', true)
@section('content')
<section class="auth-page" data-tone="dark">
    <img src="{{ config('desanur.page_images.auth') }}" alt="" data-fallback>
    <div class="auth-copy">
        <span class="eyebrow">BERGABUNG</span>
        <h1 class="display display-lg" style="margin:0">Mulai kisahmu di Sanur.</h1>
        <p class="tagline" style="margin:0">Akun Wisatawan gratis untuk menyimpan favorit, review, dan itinerary.</p>
    </div>
    <form class="auth-card" method="POST" action="{{ route('register.post') }}">
        @csrf
        <div>
            <span class="eyebrow" style="color:var(--brass)">Registrasi</span>
            <h2 class="display display-sm" style="margin-top:10px">Buat akun Wisatawan</h2>
        </div>
        <label class="field"><span>Nama</span><input class="input" name="name" value="{{ old('name') }}" maxlength="100" required autofocus>@error('name')<small class="error-text">{{ $message }}</small>@enderror</label>
        <label class="field"><span>Email</span><input class="input" type="email" name="email" value="{{ old('email') }}" maxlength="150" required>@error('email')<small class="error-text">{{ $message }}</small>@enderror</label>
        <label class="field"><span>Password (min. 8 karakter)</span><input class="input" type="password" name="password" required autocomplete="new-password">@error('password')<small class="error-text">{{ $message }}</small>@enderror</label>
        <label class="field"><span>Konfirmasi password</span><input class="input" type="password" name="password_confirmation" required autocomplete="new-password"></label>
        <button class="btn btn-dark btn-block" type="submit">Buat Akun <x-icon name="arrow"/></button>
        <p class="muted" style="margin:0;text-align:center">Sudah punya akun? <a href="{{ route('login') }}" style="color:var(--ink);text-decoration:underline">Login</a></p>
    </form>
</section>
@endsection

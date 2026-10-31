@extends('layouts.app')
@section('title', 'Login')
@section('tone', 'dark')
@section('no_footer', true)
@section('content')
<section class="auth-page" data-tone="dark">
    <img src="{{ config('desanur.page_images.auth') }}" alt="" data-fallback>
    <div class="auth-copy">
        <span class="eyebrow">SELAMAT DATANG KEMBALI</span>
        <h1 class="display display-lg" style="margin:0">Sanur menunggumu.</h1>
        <p class="tagline" style="margin:0">Simpan favorit, beri ulasan, dan kelola itinerary perjalananmu.</p>
    </div>
    <form class="auth-card" method="POST" action="{{ route('login.post') }}">
        @csrf
        <div>
            <span class="eyebrow" style="color:var(--brass)">Login</span>
            <h2 class="display display-sm" style="margin-top:10px">Masuk ke DeSanur</h2>
        </div>
        @if ($errors->any())<div class="alert error">{{ $errors->first() }}</div>@endif
        <label class="field"><span>Email</span><input class="input" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email"></label>
        <label class="field"><span>Password</span><input class="input" type="password" name="password" required autocomplete="current-password"></label>
        <button class="btn btn-dark btn-block" type="submit">Login <x-icon name="arrow"/></button>
        <p class="muted" style="margin:0;text-align:center">Belum punya akun? <a href="{{ route('register') }}" style="color:var(--ink);text-decoration:underline">Registrasi Wisatawan</a></p>
        <div class="demo-accounts">
            <strong style="color:var(--ink)">Akun uji (seeder)</strong>
            <span>Admin: admin@desanur.id · password</span>
            <span>Wisatawan: wisatawan@desanur.id · password</span>
        </div>
    </form>
</section>
@endsection

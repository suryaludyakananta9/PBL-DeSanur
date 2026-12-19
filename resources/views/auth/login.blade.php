@extends('layouts.app')
@section('title', __('Login'))
@section('tone', 'dark')
@section('no_footer', true)
@section('content')
<section class="auth-page" data-tone="dark">
    <img src="{{ \App\Support\Media::url(config('desanur.page_images.auth')) }}" alt="" data-fallback>
    <div class="auth-copy">
        <span class="eyebrow">{{ __('SELAMAT DATANG KEMBALI') }}</span>
        <h1 class="display display-lg" style="margin:0">{{ __('Sanur menunggumu.') }}</h1>
        <p class="tagline" style="margin:0">{{ __('Simpan favorit, beri ulasan, dan kelola itinerary perjalananmu.') }}</p>
    </div>
    <form class="auth-card" method="POST" action="{{ route('login.post') }}">
        @csrf
        <div>
            <span class="eyebrow" style="color:var(--brass)">Login</span>
            <h2 class="display display-sm" style="margin-top:10px">{{ __('Masuk ke DeSanur') }}</h2>
        </div>
        @if ($errors->any())<div class="alert error">{{ $errors->first() }}</div>@endif
        @if (session()->has(\App\Http\Controllers\TripPlannerController::PENDING))
            <div class="alert">{{ __('Kriteria Trip Planner-mu sudah tersimpan. Setelah login, trip langsung disusun beserta peta dan rute Google Maps.') }}</div>
        @endif
        <label class="field"><span>Email</span><input class="input" type="email" name="email" value="{{ old('email') }}" maxlength="150" required autofocus autocomplete="email"></label>
        <label class="field"><span>{{ __('Password') }}</span><input class="input" type="password" name="password" maxlength="64" required autocomplete="current-password"></label>
        <button class="btn btn-dark btn-block" type="submit">Login <x-icon name="arrow"/></button>
        <p class="muted" style="margin:0;text-align:center">{{ __('Belum punya akun?') }} <a href="{{ route('register') }}" style="color:var(--ink);text-decoration:underline">{{ __('Registrasi Wisatawan') }}</a></p>
        {{-- Info akun uji hanya tampil di mode local (information_disclosure: kredensial tidak boleh tampil di server publik) --}}
        @if (app()->environment('local'))
            <div class="demo-accounts">
                <strong style="color:var(--ink)">{{ __('Akun uji (seeder, hanya mode local)') }}</strong>
                <span>Admin: admin@desanur.id · password</span>
                <span>{{ __('Wisatawan') }}: wisatawan@desanur.id · password</span>
            </div>
        @endif
    </form>
</section>
@endsection

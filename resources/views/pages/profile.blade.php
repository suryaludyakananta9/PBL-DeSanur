@extends('layouts.app')
@section('title', 'Profil')
@section('tone', 'dark')
@section('content')
<x-page-hero :image="config('desanur.page_images.profile')" eyebrow="PROFIL" title="{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::before($user->name, ' ')) }}" tagline="Kelola data akun Wisatawan" :short="true" :cue="false"/>
<section class="section">
    <div class="wrap profile-grid">
        <aside class="profile-card">
            <span class="avatar">{{ \Illuminate\Support\Str::substr($user->name, 0, 1) }}</span>
            <div><h2 class="display display-sm" style="margin:0">{{ $user->name }}</h2><small style="opacity:.7">{{ $user->email }} · Wisatawan</small></div>
            <dl>
                <dt>Favorit</dt><dd>{{ $user->favorites_count }}</dd>
                <dt>Itinerary</dt><dd>{{ $user->itineraries_count }}</dd>
                <dt>Review</dt><dd>{{ $user->reviews_count }}</dd>
            </dl>
            <div style="display:flex;gap:10px;flex-wrap:wrap">
                <a class="btn btn-light btn-sm" href="{{ route('traveler.favorites') }}">Favorit</a>
                <a class="btn btn-ghost btn-sm" href="{{ route('traveler.itineraries') }}">Itinerary Saya</a>
            </div>
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-ghost btn-sm" type="submit"><x-icon name="logout"/> Logout</button></form>
        </aside>
        <form class="form-card" method="POST" action="{{ route('traveler.profile.update') }}">
            @csrf @method('PUT')
            <h2 class="display display-sm" style="margin:0">Data profil</h2>
            <div class="two-col">
                <label class="field"><span>Nama</span><input class="input" name="name" value="{{ old('name', $user->name) }}" maxlength="100" required>@error('name')<small class="error-text">{{ $message }}</small>@enderror</label>
                <label class="field"><span>Email</span><input class="input" type="email" name="email" value="{{ old('email', $user->email) }}" maxlength="150" required>@error('email')<small class="error-text">{{ $message }}</small>@enderror</label>
            </div>
            <h3 class="display" style="font-size:24px;margin:10px 0 0">Ganti password <small class="muted" style="font-family:var(--sans);font-size:13px">(opsional)</small></h3>
            <label class="field"><span>Password saat ini</span><input class="input" type="password" name="current_password" autocomplete="current-password">@error('current_password')<small class="error-text">{{ $message }}</small>@enderror</label>
            <div class="two-col">
                <label class="field"><span>Password baru</span><input class="input" type="password" name="password" autocomplete="new-password">@error('password')<small class="error-text">{{ $message }}</small>@enderror</label>
                <label class="field"><span>Konfirmasi password baru</span><input class="input" type="password" name="password_confirmation" autocomplete="new-password"></label>
            </div>
            <div><button class="btn btn-dark" type="submit">Simpan Profil</button></div>
        </form>
    </div>
</section>
@endsection

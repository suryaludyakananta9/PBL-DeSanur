@extends('admin.layout')
@section('title', $title)
@section('content')
<div class="admin-top">
    <div><span class="eyebrow">{{ $scope ? 'UC-13' : 'UC-12' }}</span><h1>{{ $title }}</h1></div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
        @if ($scope)
            @foreach ($categories as $c)
                <a class="btn btn-outline btn-sm" href="{{ route('admin.destinations.create', ['category' => $c->id]) }}"><x-icon name="plus"/> {{ $c->slug === 'kuliner' ? __('Kuliner baru') : __('Event baru') }}</a>
            @endforeach
        @else
            <a class="btn btn-dark" href="{{ route('admin.destinations.create') }}"><x-icon name="plus"/> {{ __('Tambah destinasi') }}</a>
        @endif
    </div>
</div>
@if ($scope)
    @include('admin._data-tabs')
    <div class="alert" style="margin-bottom:16px">{!! __('Data :event dan :kuliner dikelola sebagai destinasi pada kategori “Kuliner” dan “Event dan Aktivitas Lokal” (sesuai rancangan basis data SRS). Jadwal event dicatat pada kolom jam operasional.', ['event' => '<strong>'.e(__('Event')).'</strong>', 'kuliner' => '<strong>'.e(__('Kuliner')).'</strong>']) !!}</div>
@endif

<form class="toolbar" method="GET">
    <input class="input boxed" name="q" aria-label="{{ __('Cari nama destinasi…') }}" value="{{ request('q') }}" maxlength="100" placeholder="{{ __('Cari nama destinasi…') }}">
    <select class="select boxed" name="category" aria-label="{{ __('Kategori') }}">
        <option value="">{{ __('Semua kategori') }}</option>
        @foreach ($categories as $c)<option value="{{ $c->id }}" @selected(request('category') == $c->id)>{{ $c->display_name }}</option>@endforeach
    </select>
    <select class="select boxed" name="status" aria-label="{{ __('Status') }}">
        <option value="">{{ __('Semua status') }}</option>
        <option value="published" @selected(request('status') === 'published')>{{ __('Published') }}</option>
        <option value="draft" @selected(request('status') === 'draft')>{{ __('Draft') }}</option>
    </select>
    <select class="select boxed" name="verifikasi" aria-label="{{ __('Verifikasi') }}">
        <option value="">{{ __('Semua data') }}</option>
        <option value="belum" @selected(request('verifikasi') === 'belum')>{{ __('Belum diverifikasi') }}</option>
        <option value="sudah" @selected(request('verifikasi') === 'sudah')>{{ __('Terverifikasi') }}</option>
    </select>
    <button class="btn btn-dark btn-sm" type="submit">{{ __('Terapkan') }}</button>
</form>

<div class="table-wrap">
    <table class="table">
        <thead><tr><th></th><th>{{ __('Destinasi') }}</th><th>{{ __('Kategori') }}</th><th>{{ __('Harga') }}</th><th>{{ __('Kunjungan') }}</th><th>Status</th><th>{{ __('Aksi') }}</th></tr></thead>
        <tbody>
        @forelse ($destinations as $d)
            <tr>
                <td><img class="thumb" src="{{ $d->cover_url }}" alt="" data-fallback></td>
                <td class="name">{{ $d->name }}<small>{{ $d->zone_label }} · {{ $d->hasCoordinates() ? __('koordinat ✓') : __('tanpa koordinat') }} · {{ $d->verified_at ? __('terverifikasi') : __('estimasi') }}</small></td>
                <td>{{ $d->category->display_name }}</td>
                <td>{{ $d->price_label }}</td>
                <td>{{ $d->estimated_visit_minutes ? __(':count mnt', ['count' => $d->estimated_visit_minutes]) : '-' }}</td>
                <td>
                    <form method="POST" action="{{ route('admin.destinations.status', $d) }}">@csrf @method('PATCH')
                        <input type="hidden" name="status" value="{{ $d->status === 'published' ? 'draft' : 'published' }}">
                        <button class="status {{ $d->status }}" style="border:0;cursor:pointer" type="submit" title="{{ __('Klik untuk ubah status') }}">{{ $d->status }}</button>
                    </form>
                </td>
                <td>
                    <div class="row-actions">
                        <a class="mini-btn" href="{{ route('admin.destinations.edit', $d) }}"><x-icon name="edit"/> {{ __('Ubah') }}</a>
                        @if ($d->status === 'published')<a class="mini-btn" href="{{ route('destination.detail', $d->slug) }}" target="_blank" rel="noopener noreferrer" aria-label="{{ __('Lihat publik') }}" title="{{ __('Lihat publik') }}"><x-icon name="arrow-up-right"/></a>@endif
                        <form method="POST" action="{{ route('admin.destinations.delete', $d) }}">@csrf @method('DELETE')<button class="mini-btn danger" type="submit" data-confirm="{{ __('Hapus destinasi “:name”?', ['name' => $d->name]) }}" aria-label="{{ __('Hapus') }}" title="{{ __('Hapus') }}"><x-icon name="trash"/></button></form>
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="muted" style="text-align:center;padding:40px">{{ __('Belum ada data.') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<x-pager :paginator="$destinations"/>
@endsection

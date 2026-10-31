@extends('admin.layout')
@section('title', $title)
@section('content')
<div class="admin-top">
    <div><span class="eyebrow">{{ $scope ? 'UC-13' : 'UC-12' }}</span><h1>{{ $title }}</h1></div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
        @if ($scope)
            @foreach ($categories as $c)
                <a class="btn btn-outline btn-sm" href="{{ route('admin.destinations.create', ['category' => $c->id]) }}"><x-icon name="plus"/> {{ $c->slug === 'kuliner' ? 'Kuliner' : 'Event' }} baru</a>
            @endforeach
        @else
            <a class="btn btn-dark" href="{{ route('admin.destinations.create') }}"><x-icon name="plus"/> Tambah destinasi</a>
        @endif
    </div>
</div>
@if ($scope)
    @include('admin._data-tabs')
    <div class="alert" style="margin-bottom:16px">Data <strong>Event</strong> dan <strong>Kuliner</strong> dikelola sebagai destinasi pada kategori “Kuliner” dan “Event dan Aktivitas Lokal” (sesuai rancangan basis data SRS). Jadwal event dicatat pada kolom jam operasional.</div>
@endif

<form class="toolbar" method="GET">
    <input class="input boxed" name="q" value="{{ request('q') }}" placeholder="Cari nama destinasi…">
    <select class="select boxed" name="category">
        <option value="">Semua kategori</option>
        @foreach ($categories as $c)<option value="{{ $c->id }}" @selected(request('category') == $c->id)>{{ $c->name }}</option>@endforeach
    </select>
    <select class="select boxed" name="status">
        <option value="">Semua status</option>
        <option value="published" @selected(request('status') === 'published')>Published</option>
        <option value="draft" @selected(request('status') === 'draft')>Draft</option>
    </select>
    <button class="btn btn-dark btn-sm" type="submit">Terapkan</button>
</form>

<div class="table-wrap">
    <table class="table">
        <thead><tr><th></th><th>Destinasi</th><th>Kategori</th><th>Harga</th><th>Kunjungan</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody>
        @forelse ($destinations as $d)
            <tr>
                <td><img class="thumb" src="{{ $d->cover_url }}" alt="" data-fallback></td>
                <td class="name">{{ $d->name }}<small>{{ $d->zone_label }} · {{ $d->hasCoordinates() ? 'koordinat ✓' : 'tanpa koordinat' }} · {{ $d->verified_at ? 'terverifikasi' : 'estimasi' }}</small></td>
                <td>{{ $d->category->name }}</td>
                <td>{{ $d->price_label }}</td>
                <td>{{ $d->estimated_visit_minutes ? $d->estimated_visit_minutes.' mnt' : '—' }}</td>
                <td>
                    <form method="POST" action="{{ route('admin.destinations.status', $d) }}">@csrf @method('PATCH')
                        <input type="hidden" name="status" value="{{ $d->status === 'published' ? 'draft' : 'published' }}">
                        <button class="status {{ $d->status }}" style="border:0;cursor:pointer" type="submit" title="Klik untuk ubah status">{{ $d->status }}</button>
                    </form>
                </td>
                <td>
                    <div class="row-actions">
                        <a class="mini-btn" href="{{ route('admin.destinations.edit', $d) }}"><x-icon name="edit"/> Ubah</a>
                        @if ($d->status === 'published')<a class="mini-btn" href="{{ route('destination.detail', $d->slug) }}" target="_blank"><x-icon name="arrow-up-right"/></a>@endif
                        <form method="POST" action="{{ route('admin.destinations.delete', $d) }}">@csrf @method('DELETE')<button class="mini-btn danger" type="submit" data-confirm="Hapus destinasi “{{ $d->name }}”?"><x-icon name="trash"/></button></form>
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="muted" style="text-align:center;padding:40px">Belum ada data.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<x-pager :paginator="$destinations"/>
@endsection

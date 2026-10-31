@extends('admin.layout')
@section('title', 'Dashboard')
@section('content')
<div class="admin-top">
    <div><span class="eyebrow">Admin Dashboard</span><h1>Selamat datang, {{ \Illuminate\Support\Str::before(auth()->user()->name, ' ') }}.</h1></div>
    <a class="btn btn-dark" href="{{ route('admin.destinations.create') }}"><x-icon name="plus"/> Tambah destinasi</a>
</div>

<div class="stat-cards">
    <div class="stat-card dark"><small>Total destinasi</small><strong>{{ $stats['destinations'] }}</strong><span>{{ $stats['published'] }} published · {{ $stats['draft'] }} draft</span><x-icon name="pin" class="bg"/></div>
    <div class="stat-card"><small>Review pending</small><strong>{{ $stats['pending'] }}</strong><span>dari {{ $stats['reviews'] }} review</span><x-icon name="chat" class="bg"/></div>
    <div class="stat-card"><small>Kategori</small><strong>{{ $stats['categories'] }}</strong><span>{{ $stats['unverified'] }} destinasi belum diverifikasi</span><x-icon name="layers" class="bg"/></div>
    <div class="stat-card"><small>Wisatawan</small><strong>{{ $stats['wisatawan'] }}</strong><span>{{ $stats['itineraries'] }} itinerary · {{ $stats['favorites'] }} favorit</span><x-icon name="user" class="bg"/></div>
</div>

{{-- Menu cepat menuju pengelolaan data (SRS 5.3.2 no.9) --}}
<div class="quick-menu">
    <a href="{{ route('admin.destinations') }}"><x-icon name="pin"/><span><strong>Kelola Destinasi</strong><small>CRUD &amp; status publikasi</small></span></a>
    <a href="{{ route('admin.categories') }}"><x-icon name="layers"/><span><strong>Kelola Kategori</strong><small>{{ $stats['categories'] }} kategori</small></span></a>
    <a href="{{ route('admin.event-kuliner') }}"><x-icon name="kite"/><span><strong>Kelola Event &amp; Kuliner</strong><small>Data pendukung</small></span></a>
    <a href="{{ route('admin.reviews') }}"><x-icon name="chat"/><span><strong>Moderasi Review</strong><small>{{ $stats['pending'] }} menunggu</small></span></a>
</div>

<div class="admin-cols">
    <section class="panel">
        <h2>Destinasi per kategori <a href="{{ route('admin.categories') }}">Kelola kategori →</a></h2>
        @php($max = max(1, $perCategory->max('destinations_count')))
        @foreach ($perCategory as $c)
            <div class="bar-row">
                <span>{{ $c->name }}</span>
                <div class="bar"><span style="width:{{ $c->destinations_count / $max * 100 }}%"></span><span class="pub" style="width:{{ $c->published_count / $max * 100 }}%"></span></div>
                <strong>{{ $c->published_count }}/{{ $c->destinations_count }}</strong>
            </div>
        @endforeach
        <small class="muted">Batang emas = published · target MVP 8–10 destinasi per kategori (SRS).</small>
    </section>
    <section class="panel">
        <h2>Review menunggu moderasi <a href="{{ route('admin.reviews') }}">Semua →</a></h2>
        @forelse ($pendingReviews as $r)
            <div style="padding:12px 0;border-top:1px solid var(--line);display:grid;gap:4px">
                <div style="display:flex;justify-content:space-between;gap:10px"><strong>{{ $r->destination->name }}</strong><span class="stars">{{ str_repeat('★', $r->rating) }}</span></div>
                <small class="muted">{{ $r->user->name }} · {{ \Illuminate\Support\Str::limit($r->comment, 80) }}</small>
            </div>
        @empty
            <p class="muted">Tidak ada review pending. 🎉</p>
        @endforelse
    </section>
</div>

<section class="panel" style="margin-top:16px">
    <h2>Terakhir diperbarui <a href="{{ route('admin.destinations') }}">Kelola destinasi →</a></h2>
    <div class="table-wrap" style="border:0">
        <table class="table">
            <thead><tr><th>Destinasi</th><th>Kategori</th><th>Status</th><th>Verifikasi</th><th>Diperbarui</th><th></th></tr></thead>
            <tbody>
                @foreach ($recent as $d)
                    <tr>
                        <td class="name">{{ $d->name }}</td>
                        <td>{{ $d->category->name }}</td>
                        <td><span class="status {{ $d->status }}">{{ $d->status }}</span></td>
                        <td>{!! $d->verified_at ? '<span class="status approved">terverifikasi</span>' : '<span class="status pending">estimasi</span>' !!}</td>
                        <td>{{ $d->updated_at->diffForHumans() }}</td>
                        <td><a class="mini-btn" href="{{ route('admin.destinations.edit', $d) }}"><x-icon name="edit"/> Ubah</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>
@endsection

@extends('admin.layout')
@section('title', __('Dashboard'))
@section('content')
<div class="admin-top">
    <div><span class="eyebrow">{{ __('Admin Dashboard') }}</span><h1>{{ __('Selamat datang, :name.', ['name' => \Illuminate\Support\Str::before(auth()->user()->name, ' ')]) }}</h1></div>
    <a class="btn btn-dark" href="{{ route('admin.destinations.create') }}"><x-icon name="plus"/> {{ __('Tambah destinasi') }}</a>
</div>

<div class="stat-cards">
    <div class="stat-card dark"><small>{{ __('Total destinasi') }}</small><strong>{{ $stats['destinations'] }}</strong><span>{{ __(':published published · :draft draft', ['published' => $stats['published'], 'draft' => $stats['draft']]) }}</span><x-icon name="pin" class="bg"/></div>
    <div class="stat-card"><small>{{ __('Review pending') }}</small><strong>{{ $stats['pending'] }}</strong><span>{{ trans_choice('dari :count review', $stats['reviews']) }}</span><x-icon name="chat" class="bg"/></div>
    <div class="stat-card"><small>{{ __('Kategori') }}</small><strong>{{ $stats['categories'] }}</strong><a href="{{ route('admin.destinations', ['verifikasi' => 'belum']) }}" style="position:relative;z-index:1;text-decoration:underline;text-underline-offset:3px">{{ trans_choice(':count destinasi belum diverifikasi', $stats['unverified']) }}</a><x-icon name="layers" class="bg"/></div>
    <div class="stat-card"><small>{{ __('Wisatawan') }}</small><strong>{{ $stats['wisatawan'] }}</strong><span>{{ trans_choice(':count itinerary', $stats['itineraries']) }} · {{ trans_choice(':count favorit', $stats['favorites']) }}</span><x-icon name="user" class="bg"/></div>
</div>

{{-- Menu cepat menuju pengelolaan data (SRS 5.3.2 no.9) --}}
<div class="quick-menu">
    <a href="{{ route('admin.destinations') }}"><x-icon name="pin"/><span><strong>{{ __('Kelola Destinasi') }}</strong><small>{{ __('CRUD & status publikasi') }}</small></span></a>
    <a href="{{ route('admin.categories') }}"><x-icon name="layers"/><span><strong>{{ __('Kelola Kategori') }}</strong><small>{{ trans_choice(':count kategori', $stats['categories']) }}</small></span></a>
    <a href="{{ route('admin.event-kuliner') }}"><x-icon name="kite"/><span><strong>{{ __('Kelola Event & Kuliner') }}</strong><small>{{ __('Data pendukung') }}</small></span></a>
    <a href="{{ route('admin.reviews') }}"><x-icon name="chat"/><span><strong>{{ __('Moderasi Review') }}</strong><small>{{ __(':count menunggu', ['count' => $stats['pending']]) }}</small></span></a>
</div>

<div class="admin-cols">
    <section class="panel">
        <h2>{{ __('Destinasi per kategori') }} <a href="{{ route('admin.categories') }}">{{ __('Kelola kategori →') }}</a></h2>
        @php($max = max(1, $perCategory->max('destinations_count')))
        @foreach ($perCategory as $c)
            <div class="bar-row">
                <span>{{ $c->display_name }}</span>
                <div class="bar"><span style="width:{{ $c->destinations_count / $max * 100 }}%"></span><span class="pub" style="width:{{ $c->published_count / $max * 100 }}%"></span></div>
                <strong>{{ $c->published_count }}/{{ $c->destinations_count }}</strong>
            </div>
        @endforeach
        <small class="muted">{{ __('Batang emas = published · target MVP 8–10 destinasi per kategori (SRS).') }}</small>
    </section>
    <section class="panel">
        <h2>{{ __('Review menunggu moderasi') }} <a href="{{ route('admin.reviews') }}">{{ __('Semua →') }}</a></h2>
        @forelse ($pendingReviews as $r)
            <div style="padding:12px 0;border-top:1px solid var(--line);display:grid;gap:4px">
                <div style="display:flex;justify-content:space-between;gap:10px"><strong>{{ $r->destination->name }}</strong><span class="stars">{{ str_repeat('★', $r->rating) }}</span></div>
                <small class="muted">{{ $r->user->name }} · {{ \Illuminate\Support\Str::limit($r->comment, 80) }}</small>
            </div>
        @empty
            <p class="muted">{{ __('Tidak ada review pending. 🎉') }}</p>
        @endforelse
    </section>
</div>

<section class="panel" style="margin-top:16px">
    <h2>{{ __('Terakhir diperbarui') }} <a href="{{ route('admin.destinations') }}">{{ __('Kelola destinasi →') }}</a></h2>
    <div class="table-wrap" style="border:0">
        <table class="table">
            <thead><tr><th>{{ __('Destinasi') }}</th><th>{{ __('Kategori') }}</th><th>Status</th><th>{{ __('Verifikasi') }}</th><th>{{ __('Diperbarui') }}</th><th></th></tr></thead>
            <tbody>
                @foreach ($recent as $d)
                    <tr>
                        <td class="name">{{ $d->name }}</td>
                        <td>{{ $d->category->display_name }}</td>
                        <td><span class="status {{ $d->status }}">{{ $d->status }}</span></td>
                        <td>@if ($d->verified_at)<span class="status approved">{{ __('terverifikasi') }}</span>@else<span class="status pending">{{ __('estimasi') }}</span>@endif</td>
                        <td>{{ $d->updated_at->diffForHumans() }}</td>
                        <td><a class="mini-btn" href="{{ route('admin.destinations.edit', $d) }}"><x-icon name="edit"/> {{ __('Ubah') }}</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>
@endsection

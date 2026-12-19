@extends('admin.layout')
@section('title', __('Moderasi Review'))
@section('content')
<div class="admin-top">
    <div><span class="eyebrow">UC-14</span><h1>{{ __('Moderasi Review') }}</h1></div>
</div>
<div class="tabs-line">
    @foreach (['pending' => __('Pending'), 'approved' => __('Disetujui'), 'rejected' => __('Ditolak'), 'semua' => __('Semua')] as $key => $label)
        <a href="{{ route('admin.reviews', ['status' => $key]) }}" @class(['active' => $status === $key])>{{ $label }} @if ($key !== 'semua')({{ $counts[$key] ?? 0 }})@endif</a>
    @endforeach
</div>
<div style="display:grid;gap:12px">
    @forelse ($reviews as $r)
        <article class="review-card">
            <div>
                <div class="meta">
                    <span class="status {{ $r->status }}">{{ $r->status }}</span>
                    <strong style="color:var(--ink)">{{ $r->destination->name }}</strong>
                    <span>{{ __('oleh :name (:email)', ['name' => $r->user->name, 'email' => $r->user->email]) }}</span>
                    <span>{{ $r->created_at->translatedFormat('d M Y H:i') }}</span>
                    <span class="stars">{{ str_repeat('★', $r->rating) }}<span style="color:var(--stone)">{{ str_repeat('★', 5 - $r->rating) }}</span></span>
                </div>
                <p>“{{ $r->comment }}”</p>
            </div>
            <div class="row-actions">
                @if ($r->status !== 'approved')
                    <form method="POST" action="{{ route('admin.reviews.moderate', $r) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="approved"><button class="mini-btn ok" type="submit"><x-icon name="check"/> {{ __('Setujui') }}</button></form>
                @endif
                @if ($r->status !== 'rejected')
                    <form method="POST" action="{{ route('admin.reviews.moderate', $r) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="rejected"><button class="mini-btn danger" type="submit"><x-icon name="close"/> {{ __('Tolak') }}</button></form>
                @endif
            </div>
        </article>
    @empty
        <div class="empty"><h3>{{ __('Tidak ada review') }}</h3><p>{{ __('Belum ada review dengan status ini.') }}</p></div>
    @endforelse
</div>
<x-pager :paginator="$reviews"/>
@endsection

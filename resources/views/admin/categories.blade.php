@extends('admin.layout')
@section('title', __('Kelola Kategori'))
@section('content')
<div class="admin-top">
    <div><span class="eyebrow">UC-13</span><h1>{{ __('Kelola Kategori') }}</h1></div>
</div>
@include('admin._data-tabs')
@if ($errors->any())
    <div class="alert error" role="alert" style="margin-bottom:16px">
        <strong>{{ __('Data kategori belum dapat disimpan:') }}</strong>
        <ul style="margin:8px 0 0;padding-left:20px">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif
<div class="cat-cards">
    @foreach ($categories as $c)
        <form class="cat-card" method="POST" action="{{ route('admin.categories.update', $c) }}">
            @csrf @method('PUT')
            <header><x-icon :name="$c->icon"/><span class="status published">{{ trans_choice(':count destinasi', $c->destinations_count) }}</span></header>
            <label class="field"><span>{{ __('Nama') }}</span><input class="input boxed" name="name" value="{{ $c->name }}" minlength="3" maxlength="100" required></label>
            <label class="field"><span>Slug</span><input class="input boxed" name="slug" value="{{ $c->slug }}" maxlength="100" pattern="[A-Za-z0-9\-_]*" @if ($c->isOfficial()) readonly title="{{ __('Slug kategori resmi tidak dapat diubah') }}" @endif></label>
            <label class="field"><span>{{ __('Deskripsi') }}</span><textarea class="textarea boxed" name="description" rows="3" maxlength="1000" style="height:96px">{{ $c->description }}</textarea></label>
            <div class="row-actions">
                <button class="mini-btn ok" type="submit"><x-icon name="check"/> {{ __('Simpan') }}</button>
                <a class="mini-btn" href="{{ route('admin.destinations', ['category' => $c->id]) }}">{{ __('Lihat destinasi') }}</a>
                <button class="mini-btn danger" type="submit" form="del-cat-{{ $c->id }}" data-confirm="{{ __('Hapus kategori “:name”?', ['name' => $c->name]) }}" @disabled($c->destinations_count > 0) title="{{ $c->destinations_count ? __('Masih memiliki destinasi') : __('Hapus') }}" aria-label="{{ __('Hapus') }}"><x-icon name="trash"/></button>
            </div>
        </form>
        <form id="del-cat-{{ $c->id }}" method="POST" action="{{ route('admin.categories.delete', $c) }}" hidden>@csrf @method('DELETE')</form>
    @endforeach
    <form class="cat-card" method="POST" action="{{ route('admin.categories.store') }}" style="border-style:dashed">
        @csrf
        <header><strong class="display" style="font-size:26px">{{ __('Kategori baru') }}</strong><x-icon name="plus"/></header>
        <label class="field"><span>{{ __('Nama') }}</span><input class="input boxed" name="name" minlength="3" maxlength="100" required></label>
        <label class="field"><span>Slug</span><input class="input boxed" name="slug" maxlength="100" pattern="[A-Za-z0-9\-_]*" placeholder="{{ __('otomatis') }}"></label>
        <label class="field"><span>{{ __('Deskripsi') }}</span><textarea class="textarea boxed" name="description" rows="3" maxlength="1000" style="height:96px"></textarea></label>
        <div><button class="btn btn-dark btn-sm" type="submit">{{ __('Tambah kategori') }}</button></div>
    </form>
</div>
<p class="muted" style="margin-top:20px;font-size:14px">{{ __('Lima kategori resmi SRS: Wisata Alam, Kuliner, Aktivitas dan Rekreasi, Wellness dan Relaksasi, Event dan Aktivitas Lokal. Kategori yang masih memiliki destinasi tidak dapat dihapus.') }}</p>
@endsection

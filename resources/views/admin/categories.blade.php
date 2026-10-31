@extends('admin.layout')
@section('title', 'Kelola Kategori')
@section('content')
<div class="admin-top">
    <div><span class="eyebrow">UC-13</span><h1>Kelola Kategori</h1></div>
</div>
@include('admin._data-tabs')
<div class="cat-cards">
    @foreach ($categories as $c)
        <form class="cat-card" method="POST" action="{{ route('admin.categories.update', $c) }}">
            @csrf @method('PUT')
            <header><x-icon :name="$c->icon"/><span class="status published">{{ $c->destinations_count }} destinasi</span></header>
            <label class="field"><span>Nama</span><input class="input boxed" name="name" value="{{ $c->name }}" maxlength="100" required></label>
            <label class="field"><span>Slug</span><input class="input boxed" name="slug" value="{{ $c->slug }}" maxlength="100"></label>
            <label class="field"><span>Deskripsi</span><textarea class="textarea boxed" name="description" rows="3" style="height:96px">{{ $c->description }}</textarea></label>
            <div class="row-actions">
                <button class="mini-btn ok" type="submit"><x-icon name="check"/> Simpan</button>
                <a class="mini-btn" href="{{ route('admin.destinations', ['category' => $c->id]) }}">Lihat destinasi</a>
                <button class="mini-btn danger" type="submit" form="del-cat-{{ $c->id }}" data-confirm="Hapus kategori “{{ $c->name }}”?" @disabled($c->destinations_count > 0) title="{{ $c->destinations_count ? 'Masih memiliki destinasi' : 'Hapus' }}"><x-icon name="trash"/></button>
            </div>
        </form>
        <form id="del-cat-{{ $c->id }}" method="POST" action="{{ route('admin.categories.delete', $c) }}" hidden>@csrf @method('DELETE')</form>
    @endforeach
    <form class="cat-card" method="POST" action="{{ route('admin.categories.store') }}" style="border-style:dashed">
        @csrf
        <header><strong class="display" style="font-size:26px">Kategori baru</strong><x-icon name="plus"/></header>
        <label class="field"><span>Nama</span><input class="input boxed" name="name" maxlength="100" required></label>
        <label class="field"><span>Slug</span><input class="input boxed" name="slug" maxlength="100" placeholder="otomatis"></label>
        <label class="field"><span>Deskripsi</span><textarea class="textarea boxed" name="description" rows="3" style="height:96px"></textarea></label>
        <div><button class="btn btn-dark btn-sm" type="submit">Tambah kategori</button></div>
    </form>
</div>
<p class="muted" style="margin-top:20px;font-size:14px">Lima kategori resmi SRS: Wisata Alam, Kuliner, Aktivitas dan Rekreasi, Wellness dan Relaksasi, Event dan Aktivitas Lokal. Kategori yang masih memiliki destinasi tidak dapat dihapus.</p>
@endsection

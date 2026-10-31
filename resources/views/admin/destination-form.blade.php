@extends('admin.layout')
@php($d = $destination)
@php($editing = $d->exists)
@section('title', $editing ? 'Ubah '.$d->name : 'Tambah Destinasi')
@section('content')
<div class="admin-top">
    <div><span class="eyebrow">UC-12 · {{ $editing ? 'Ubah data' : 'Tambah data' }}</span><h1>{{ $editing ? $d->name : 'Destinasi baru' }}</h1></div>
    <div style="display:flex;gap:8px">
        <a class="btn btn-outline btn-sm" href="{{ route('admin.destinations') }}"><x-icon name="arrow-left"/> Kembali</a>
        @if ($editing && $d->status === 'published')<a class="btn btn-outline btn-sm" href="{{ route('destination.detail', $d->slug) }}" target="_blank">Lihat publik <x-icon name="arrow-up-right"/></a>@endif
    </div>
</div>

<form class="admin-form" method="POST" enctype="multipart/form-data" action="{{ $editing ? route('admin.destinations.update', $d) : route('admin.destinations.store') }}">
    @csrf
    @if ($editing) @method('PUT') @endif
    <div style="display:grid;gap:16px">
        <section class="panel">
            <h2>Informasi utama</h2>
            <div class="form-grid">
                <label class="field full"><span>Nama destinasi *</span><input class="input boxed" name="name" value="{{ old('name', $d->name) }}" maxlength="150" required></label>
                <label class="field"><span>Kategori *</span>
                    <select class="select boxed" name="category_id" required>
                        <option value="">Pilih kategori</option>
                        @foreach ($categories as $c)<option value="{{ $c->id }}" @selected(old('category_id', $d->category_id) == $c->id)>{{ $c->name }}</option>@endforeach
                    </select>
                </label>
                <label class="field"><span>Slug URL</span><input class="input boxed" name="slug" value="{{ old('slug', $d->slug) }}" maxlength="150" placeholder="otomatis dari nama"></label>
                <label class="field full"><span>Deskripsi</span><textarea class="textarea boxed" name="description" rows="5">{{ old('description', $d->description) }}</textarea></label>
                <label class="field full"><span>Alamat</span><input class="input boxed" name="address" value="{{ old('address', $d->address) }}" maxlength="255"></label>
                <label class="field"><span>Harga minimum (Rp)</span><input class="input boxed" type="number" step="500" min="0" name="price_min" value="{{ old('price_min', $d->price_min) }}" placeholder="kosong = belum ada data"></label>
                <label class="field"><span>Harga maksimum (Rp)</span><input class="input boxed" type="number" step="500" min="0" name="price_max" value="{{ old('price_max', $d->price_max) }}"></label>
                <label class="field"><span>Jam operasional / jadwal event</span><input class="input boxed" name="opening_hours" value="{{ old('opening_hours', $d->opening_hours) }}" maxlength="100" placeholder="08.00 – 17.00"></label>
                <label class="field"><span>Estimasi waktu kunjungan (menit)</span><input class="input boxed" type="number" min="5" max="600" name="estimated_visit_minutes" value="{{ old('estimated_visit_minutes', $d->estimated_visit_minutes) }}"></label>
            </div>
        </section>

        <section class="panel">
            <h2>Lokasi & koordinat</h2>
            <p class="muted" style="margin:-8px 0 0;font-size:14px">Klik peta untuk mengisi koordinat. Tanpa koordinat, destinasi tidak tampil di peta maupun Trip Planner.</p>
            <div id="admin-pick-map" data-lat="{{ old('latitude', $d->latitude) }}" data-lng="{{ old('longitude', $d->longitude) }}"></div>
            <div class="form-grid">
                <label class="field"><span>Latitude</span><input class="input boxed" name="latitude" value="{{ old('latitude', $d->latitude) }}" data-lat-input></label>
                <label class="field"><span>Longitude</span><input class="input boxed" name="longitude" value="{{ old('longitude', $d->longitude) }}" data-lng-input></label>
            </div>
        </section>

        <section class="panel">
            <h2>Gambar destinasi</h2>
            @if ($editing && $d->images->isNotEmpty())
                <div class="img-grid">
                    @foreach ($d->images as $image)
                        <div class="img-item">
                            <img src="{{ $image->url }}" alt="" data-fallback>
                            <input class="input boxed" name="alt[{{ $image->id }}]" value="{{ $image->alt_text }}" maxlength="150" placeholder="Teks alternatif">
                            <div style="display:flex;gap:6px;align-items:center">
                                <input class="input boxed" type="number" name="order[{{ $image->id }}]" value="{{ $image->sort_order }}" style="width:70px" title="Urutan">
                                <button class="mini-btn danger" type="submit" form="del-img-{{ $image->id }}" data-confirm="Hapus gambar ini?"><x-icon name="trash"/></button>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
            <label class="field"><span>Unggah gambar (maks. 3 MB per file)</span><input class="input boxed" type="file" name="images[]" accept="image/*" multiple style="padding-top:12px"></label>
            <label class="field"><span>Atau URL gambar (satu per baris)</span><textarea class="textarea boxed" name="image_urls" rows="2" placeholder="https://…">{{ old('image_urls') }}</textarea></label>
        </section>
    </div>

    <div style="display:grid;gap:16px;position:sticky;top:20px">
        <section class="panel">
            <h2>Publikasi</h2>
            <div class="seg" style="grid-template-columns:1fr 1fr">
                <label><input type="radio" name="status" value="draft" @checked(old('status', $d->status) === 'draft')>Draft</label>
                <label><input type="radio" name="status" value="published" @checked(old('status', $d->status) === 'published')>Published</label>
            </div>
            <label class="field"><span>Sumber informasi (URL)</span><input class="input boxed" type="url" name="source_url" value="{{ old('source_url', $d->source_url) }}" maxlength="255" placeholder="https://"></label>
            <label class="switch" style="color:var(--ink)"><input type="checkbox" name="verified" value="1" @checked(old('verified', $d->verified_at !== null)) style="background:var(--stone)"> Data sudah diverifikasi</label>
            <small class="muted">{{ $d->verified_at ? 'Diverifikasi '.$d->verified_at->translatedFormat('d M Y H:i') : 'KNF-07: data yang belum diverifikasi ditampilkan sebagai estimasi.' }}</small>
            <button class="btn btn-dark btn-block" type="submit">{{ $editing ? 'Simpan perubahan' : 'Simpan destinasi' }}</button>
        </section>
        <section class="panel">
            <h2>Fasilitas</h2>
            <div class="checks">
                @foreach ($facilities as $f)
                    <label><input type="checkbox" name="facilities[]" value="{{ $f->id }}" @checked(in_array($f->id, old('facilities', $d->exists ? $d->facilities->pluck('id')->all() : [])))> {{ $f->name }}</label>
                @endforeach
            </div>
        </section>
    </div>
</form>

@if ($editing)
    @foreach ($d->images as $image)
        <form id="del-img-{{ $image->id }}" method="POST" action="{{ route('admin.images.delete', $image) }}" hidden>@csrf @method('DELETE')</form>
    @endforeach
@endif
@endsection

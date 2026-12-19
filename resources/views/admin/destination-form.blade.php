@extends('admin.layout')
@php($d = $destination)
@php($editing = $d->exists)
@section('title', $editing ? __('Ubah :name', ['name' => $d->name]) : __('Tambah Destinasi'))
@section('content')
<div class="admin-top">
    <div><span class="eyebrow">UC-12 · {{ $editing ? __('Ubah data') : __('Tambah data') }}</span><h1>{{ $editing ? $d->name : __('Destinasi baru') }}</h1></div>
    <div style="display:flex;gap:8px">
        <a class="btn btn-outline btn-sm" href="{{ route('admin.destinations') }}"><x-icon name="arrow-left"/> {{ __('Kembali') }}</a>
        @if ($editing && $d->status === 'published')<a class="btn btn-outline btn-sm" href="{{ route('destination.detail', $d->slug) }}" target="_blank" rel="noopener noreferrer">{{ __('Lihat publik') }} <x-icon name="arrow-up-right"/></a>@endif
    </div>
</div>

<form class="admin-form" method="POST" enctype="multipart/form-data" action="{{ $editing ? route('admin.destinations.update', $d) : route('admin.destinations.store') }}">
    @csrf
    @if ($editing) @method('PUT') @endif
    <div style="display:grid;gap:16px">
        @if ($errors->any())
            <div class="alert error" role="alert">
                <strong>{{ __('Data belum dapat disimpan. Periksa isian berikut:') }}</strong>
                <ul style="margin:8px 0 0;padding-left:20px">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif
        <section class="panel">
            <h2>{{ __('Informasi utama') }}</h2>
            <div class="form-grid">
                <label class="field full"><span>{{ __('Nama destinasi *') }}</span><input class="input boxed" name="name" value="{{ old('name', $d->name) }}" maxlength="150" required></label>
                <label class="field"><span>{{ __('Kategori *') }}</span>
                    <select class="select boxed" name="category_id" required>
                        <option value="">{{ __('Pilih kategori') }}</option>
                        @foreach ($categories as $c)<option value="{{ $c->id }}" @selected(old('category_id', $d->category_id) == $c->id)>{{ $c->display_name }}</option>@endforeach
                    </select>
                </label>
                <label class="field"><span>{{ __('Slug URL') }}</span><input class="input boxed" name="slug" value="{{ old('slug', $d->slug) }}" maxlength="150" placeholder="{{ __('otomatis dari nama') }}"></label>
                <label class="field full"><span>{{ __('Deskripsi') }}</span><textarea class="textarea boxed" name="description" rows="5" maxlength="5000">{{ old('description', $d->description) }}</textarea>
                    <small class="muted" style="font-size:13px">{{ __('Tulis konten dalam Bahasa Indonesia. Halaman berbahasa Inggris memakai terjemahan yang sudah disiapkan tim; bila teks ini diubah, halaman Inggris sementara menampilkan teks Indonesia terbaru sampai terjemahannya diperbarui.') }}</small></label>
                <label class="field full"><span>{{ __('Alamat') }}</span><input class="input boxed" name="address" value="{{ old('address', $d->address) }}" maxlength="255"></label>
                <label class="field"><span>{{ __('Harga minimum (Rp)') }}</span><input class="input boxed" type="number" step="500" min="0" name="price_min" value="{{ old('price_min', $d->price_min) }}" placeholder="{{ __('kosong = belum ada data') }}"></label>
                <label class="field"><span>{{ __('Harga maksimum (Rp)') }}</span><input class="input boxed" type="number" step="500" min="0" name="price_max" value="{{ old('price_max', $d->price_max) }}"></label>
                <label class="field"><span>{{ __('Jam operasional / jadwal event') }}</span><input class="input boxed" name="opening_hours" value="{{ old('opening_hours', $d->opening_hours) }}" maxlength="100" placeholder="08.00 – 17.00"></label>
                <label class="field"><span>{{ __('Estimasi waktu kunjungan (menit)') }}</span><input class="input boxed" type="number" min="5" max="600" name="estimated_visit_minutes" value="{{ old('estimated_visit_minutes', $d->estimated_visit_minutes) }}"></label>
            </div>
        </section>

        <section class="panel">
            <h2>{{ __('Lokasi & koordinat') }}</h2>
            <p class="muted" style="margin:-8px 0 0;font-size:14px">{{ __('Klik peta untuk mengisi koordinat. Tanpa koordinat, destinasi tidak tampil di peta maupun Trip Planner.') }}</p>
            <div id="admin-pick-map" data-lat="{{ old('latitude', $d->latitude) }}" data-lng="{{ old('longitude', $d->longitude) }}"></div>
            <div class="form-grid">
                <label class="field"><span>Latitude</span><input class="input boxed" type="number" step="any" min="{{ config('desanur.validation.sanur_bounds.lat_min') }}" max="{{ config('desanur.validation.sanur_bounds.lat_max') }}" name="latitude" value="{{ old('latitude', $d->latitude) }}" data-lat-input></label>
                <label class="field"><span>Longitude</span><input class="input boxed" type="number" step="any" min="{{ config('desanur.validation.sanur_bounds.lng_min') }}" max="{{ config('desanur.validation.sanur_bounds.lng_max') }}" name="longitude" value="{{ old('longitude', $d->longitude) }}" data-lng-input></label>
            </div>
        </section>

        <section class="panel">
            <h2>{{ __('Gambar destinasi') }}</h2>
            @if ($editing && $d->images->isNotEmpty())
                <div class="img-grid">
                    @foreach ($d->images as $image)
                        <div class="img-item">
                            <img src="{{ $image->url }}" alt="" data-fallback>
                            <input class="input boxed" name="alt[{{ $image->id }}]" value="{{ $image->alt_text }}" maxlength="150" placeholder="{{ __('Teks alternatif') }}" aria-label="{{ __('Teks alternatif') }}">
                            <div style="display:flex;gap:6px;align-items:center">
                                <input class="input boxed" type="number" min="0" max="99" name="order[{{ $image->id }}]" value="{{ $image->sort_order }}" style="width:70px" title="{{ __('Urutan') }}" aria-label="{{ __('Urutan') }}">
                                <button class="mini-btn danger" type="submit" form="del-img-{{ $image->id }}" data-confirm="{{ __('Hapus gambar ini?') }}" aria-label="{{ __('Hapus gambar ini?') }}"><x-icon name="trash"/></button>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
            <label class="field"><span>{{ __('Unggah gambar (maks. 3 MB per file)') }}</span><input class="input boxed" type="file" name="images[]" accept="image/jpeg,image/png,image/webp" multiple style="padding-top:12px"></label>
            <label class="field"><span>{{ __('Atau URL gambar (satu per baris)') }}</span><textarea class="textarea boxed" name="image_urls" rows="2" placeholder="{{ __('https://…') }}">{{ old('image_urls') }}</textarea></label>
        </section>
    </div>

    <div style="display:grid;gap:16px;position:sticky;top:20px">
        <section class="panel">
            <h2>{{ __('Publikasi') }}</h2>
            <div class="seg" style="grid-template-columns:1fr 1fr">
                <label><input type="radio" name="status" value="draft" @checked(old('status', $d->status) === 'draft')>{{ __('Draft') }}</label>
                <label><input type="radio" name="status" value="published" @checked(old('status', $d->status) === 'published')>{{ __('Published') }}</label>
            </div>
            <label class="field"><span>{{ __('Sumber informasi (URL)') }}</span><input class="input boxed" type="url" name="source_url" value="{{ old('source_url', $d->source_url) }}" maxlength="255" placeholder="https://"></label>
            <label class="switch" style="color:var(--ink)"><input type="checkbox" name="verified" value="1" @checked(old('verified', $d->verified_at !== null)) style="background:var(--stone)"> {{ __('Data sudah diverifikasi') }}</label>
            <small class="muted">{{ $d->verified_at ? __('Diverifikasi :date', ['date' => $d->verified_at->translatedFormat('d M Y H:i')]) : __('KNF-07: data yang belum diverifikasi ditampilkan sebagai estimasi.') }}</small>
            <button class="btn btn-dark btn-block" type="submit">{{ $editing ? __('Simpan perubahan') : __('Simpan destinasi') }}</button>
        </section>
        <section class="panel">
            <h2>{{ __('Fasilitas') }}</h2>
            <div class="checks">
                @foreach ($facilities as $f)
                    <label><input type="checkbox" name="facilities[]" value="{{ $f->id }}" @checked(in_array($f->id, old('facilities', $d->exists ? $d->facilities->pluck('id')->all() : [])))> {{ $f->display_name }}</label>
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

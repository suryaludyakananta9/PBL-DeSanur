@extends('layouts.app')
@section('title', 'Favorit')
@section('tone', 'dark')
@section('content')
<x-page-hero :image="config('desanur.page_images.favorites')" eyebrow="FAVORIT" title="TERSIMPAN" tagline="Destinasi yang ingin kamu kunjungi kembali" :short="true" :cue="false"/>
<section class="section">
    <div class="wrap">
        @if ($favorites->isEmpty())
            <div class="empty">
                <x-ornament/>
                <h3>Belum ada destinasi favorit</h3>
                <p>Tekan ikon hati pada kartu atau halaman destinasi untuk menyimpannya di sini.</p>
                <a class="btn btn-dark" href="{{ route('explore') }}">Explore Sanur</a>
            </div>
        @else
            <div class="split-head">
                <h2 class="display display-md" style="margin:0">{{ $favorites->count() }} destinasi favorit</h2>
                <a class="link-arrow" href="{{ route('planner.index') }}">Susun jadi Trip Planner <x-icon name="arrow"/></a>
            </div>
            <div class="cards-grid">
                @foreach ($favorites as $fav)
                    <x-destination-card :destination="$fav->destination"/>
                @endforeach
            </div>
        @endif
    </div>
</section>
@endsection

@push('scripts')
<script>
    // Activity Diagram UC-10: setelah favorit ditambah/dihapus, tampilkan daftar favorit terbaru.
    document.addEventListener('livewire:init', () => window.Livewire.on('favorites-updated', () => setTimeout(() => location.reload(), 600)));
</script>
@endpush

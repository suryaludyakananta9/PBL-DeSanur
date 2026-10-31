@extends('layouts.app')
@section('title', 'Cari & Filter')
@section('tone', 'dark')
@section('content')
    <x-page-hero :image="config('desanur.page_images.search')" eyebrow="CARI & FILTER" title="TEMUKAN" tagline="Saring destinasi menurut kata kunci, kategori, harga, dan minat" :short="true"/>
    <section class="section">
        <div class="wrap">
            @livewire(\App\Livewire\Public\Search\SmartSearch::class)
        </div>
    </section>
@endsection

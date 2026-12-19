@extends('layouts.app')
@section('title', __('Cari & Filter'))
@section('tone', 'dark')
@section('content')
    <x-page-hero :image="config('desanur.page_images.search')" :eyebrow="__('CARI & FILTER')" :title="__('TEMUKAN')" :tagline="__('Saring destinasi menurut kata kunci, kategori, harga, dan minat')" :short="true"/>
    <section class="section">
        <div class="wrap">
            @livewire(\App\Livewire\Public\Search\SmartSearch::class)
        </div>
    </section>
@endsection

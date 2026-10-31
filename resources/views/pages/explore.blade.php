@extends('layouts.app')
@section('title', 'Explore Sanur')
@section('tone', 'dark')
@section('content')
    <x-page-hero :image="config('desanur.page_images.explore')" eyebrow="EXPLORE" title="SANUR" tagline="Lima Wajah Pesisir Timur Bali" :short="true"/>
    @livewire(\App\Livewire\Public\Explore\ExploreSanur::class)
@endsection

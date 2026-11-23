@extends('layouts.app')
@section('title', __('Explore Sanur'))
@section('tone', 'dark')
@section('content')
    <x-page-hero :image="config('desanur.page_images.explore')" :eyebrow="__('EXPLORE')" title="SANUR" :tagline="__('Lima Wajah Pesisir Timur Bali')" :short="true"/>
    @livewire(\App\Livewire\Public\Explore\ExploreSanur::class)
@endsection

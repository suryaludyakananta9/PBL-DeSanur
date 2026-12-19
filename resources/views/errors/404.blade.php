@extends('errors.layout')
@section('code', '404')
@section('heading', __('Halaman tidak ditemukan'))
@section('message', __('Halaman atau destinasi yang kamu cari tidak tersedia, mungkin sudah dipindahkan atau belum dipublikasikan.'))
@section('actions')
    <a class="btn" href="{{ route('explore') }}">{{ __('Explore Sanur') }}</a>
@endsection

@extends('errors.layout')
@php($prev = url()->previous())
@php($back = \App\Http\Middleware\SafeRedirects::isSafe($prev, request()) ? $prev : url('/'))
@section('code', '419')
@section('heading', __('Permintaan ditolak'))
@section('message', __('Token keamanan formulir tidak ada atau sesi sudah kedaluwarsa. Muat ulang halaman, lalu kirim formulir kembali.'))
@section('actions')
    <a class="btn" href="{{ $back }}">{{ __('Kembali ke halaman sebelumnya') }}</a>
@endsection

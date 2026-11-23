@extends('errors.layout')
@php($msg = $exception->getMessage())
@section('code', '403')
@section('heading', __('Akses ditolak'))
@section('message', $msg && $msg !== 'This action is unauthorized.' && $msg !== 'Forbidden' ? __($msg) : __('Kamu tidak memiliki izin untuk membuka atau mengubah data ini.'))
@section('actions')
    @guest<a class="btn" href="{{ route('login') }}">Login</a>@endguest
@endsection

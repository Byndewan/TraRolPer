@extends('errors.layout')

@section('code', '419')
@section('icon', 'far fa-hourglass')
@section('title', __('Sesi kedaluwarsa'))
@section('message', __('Halaman terlalu lama dibiarkan terbuka. Muat ulang lalu coba lagi.'))


@section('actions')
    <button type="button" class="btn btn-primary btn-lg" onclick="history.back()"><i class="fas fa-redo me-2"></i>{{ __('Kembali & Coba Lagi') }}</button>
    <a href="{{ url('/') }}" class="btn btn-ghost btn-lg">{{ __('Kembali ke Beranda') }}</a>
@endsection

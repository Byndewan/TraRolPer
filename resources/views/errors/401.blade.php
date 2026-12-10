@extends('errors.layout')

@section('code', '401')
@section('icon', 'fas fa-user-lock')
@section('title', __('Perlu masuk dulu'))
@section('message', __('Silakan masuk ke akun Anda untuk membuka halaman ini.'))


@section('actions')
    <a href="{{ url('/login') }}" class="btn btn-primary btn-lg"><i class="fas fa-sign-in-alt me-2"></i>{{ __('Masuk') }}</a>
    <a href="{{ url('/') }}" class="btn btn-ghost btn-lg">{{ __('Kembali ke Beranda') }}</a>
@endsection

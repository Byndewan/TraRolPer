@extends('front.layout.auth')

@section('title', __('Lupa Password'))
@section('robots', 'noindex, nofollow')
@section('auth_visual_title', __('Tenang, akun Anda aman.'))
@section('auth_visual_text', __('Kami kirimkan tautan untuk membuat kata sandi baru. Tautan berlaku 60 menit.'))

@section('auth_form')
    <div class="feature-icon"><i class="fas fa-key"></i></div>
    <h1>{{ __('Lupa kata sandi?') }}</h1>
    <p class="text-muted mb-4">{{ __('Masukkan email akun Anda, kami kirimkan tautan untuk mengatur ulang kata sandi.') }}</p>

    <form action="{{ route('forget_password_submit') }}" method="post" class="d-grid gap-3">
        @csrf
        <div>
            <label for="email" class="form-label">{{ __('Email') }}</label>
            <div class="input-icon">
                <i class="far fa-envelope"></i>
                <input type="email" class="form-control" id="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email" placeholder="nama@email.com">
            </div>
        </div>
        <button type="submit" class="btn btn-primary btn-lg w-100">{{ __('Kirim Tautan Reset') }}</button>
    </form>

    <a href="{{ route('login') }}" class="link-arrow justify-content-center mt-4"><i class="fas fa-arrow-left"></i> {{ __('Kembali ke halaman masuk') }}</a>
@endsection

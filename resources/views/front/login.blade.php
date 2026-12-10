@extends('front.layout.auth')

@section('title', __('Masuk'))
@section('robots', 'noindex, follow')

@section('auth_form')
    <h1>{{ __('Selamat datang kembali') }}</h1>
    <p class="text-muted mb-4">{{ __('Masuk untuk melanjutkan pemesanan dan melihat perjalanan Anda.') }}</p>

    @include('front.partials.google_button')

    <form action="{{ route('login_submit') }}" method="post" class="d-grid gap-3">
        @csrf
        <div>
            <label for="email" class="form-label">{{ __('Email') }}</label>
            <div class="input-icon">
                <i class="far fa-envelope"></i>
                <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email" placeholder="nama@email.com">
            </div>
        </div>
        <div>
            <div class="d-flex justify-content-between align-items-baseline">
                <label for="password" class="form-label">{{ __('Kata sandi') }}</label>
                <a href="{{ route('forget_password') }}" class="small fw-semibold">{{ __('Lupa kata sandi?') }}</a>
            </div>
            <div class="password-wrap">
                <input type="password" class="form-control @error('password') is-invalid @enderror" id="password" name="password" required autocomplete="current-password">
                <button type="button" class="toggle-password" aria-label="{{ __('Tampilkan kata sandi') }}" aria-pressed="false"><i class="far fa-eye"></i></button>
            </div>
        </div>
        <button type="submit" class="btn btn-primary btn-lg w-100 mt-1">{{ __('Masuk') }}</button>
    </form>

    <p class="text-center text-muted mt-4 mb-0">{{ __('Belum punya akun?') }} <a href="{{ route('registration') }}" class="fw-semibold">{{ __('Daftar sekarang') }}</a></p>
@endsection

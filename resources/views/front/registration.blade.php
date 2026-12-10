@extends('front.layout.auth')

@section('title', __('Daftar'))
@section('robots', 'noindex, follow')
@section('auth_visual_title', __('Gabung dan mulai rencanakan liburanmu.'))

@section('auth_form')
    <h1>{{ __('Buat akun baru') }}</h1>
    <p class="text-muted mb-4">{{ __('Gratis, hanya butuh satu menit.') }}</p>

    @include('front.partials.google_button')

    <form action="{{ route('registration_submit') }}" method="post" class="d-grid gap-3">
        @csrf
        <div>
            <label for="name" class="form-label">{{ __('Nama lengkap') }}</label>
            <div class="input-icon">
                <i class="far fa-user"></i>
                <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name') }}" required autocomplete="name">
            </div>
        </div>
        <div>
            <label for="email" class="form-label">{{ __('Email') }}</label>
            <div class="input-icon">
                <i class="far fa-envelope"></i>
                <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email') }}" required autocomplete="email" placeholder="nama@email.com">
            </div>
        </div>
        <div class="row g-3">
            <div class="col-sm-6">
                <label for="password" class="form-label">{{ __('Kata sandi') }}</label>
                <div class="password-wrap">
                    <input type="password" class="form-control @error('password') is-invalid @enderror" id="password" name="password" required autocomplete="new-password" minlength="8">
                    <button type="button" class="toggle-password" aria-label="{{ __('Tampilkan kata sandi') }}" aria-pressed="false"><i class="far fa-eye"></i></button>
                </div>
            </div>
            <div class="col-sm-6">
                <label for="retype_password" class="form-label">{{ __('Ulangi kata sandi') }}</label>
                <div class="password-wrap">
                    <input type="password" class="form-control @error('retype_password') is-invalid @enderror" id="retype_password" name="retype_password" required autocomplete="new-password">
                    <button type="button" class="toggle-password" aria-label="{{ __('Tampilkan kata sandi') }}" aria-pressed="false"><i class="far fa-eye"></i></button>
                </div>
            </div>
        </div>
        <p class="xsmall text-muted mb-0">
            {{ __('Dengan mendaftar, Anda menyetujui') }} <a href="{{ route('terms') }}">{{ __('Ketentuan Penggunaan') }}</a>
            {{ __('dan') }} <a href="{{ route('privacy') }}">{{ __('Kebijakan Privasi') }}</a>.
        </p>
        <button type="submit" class="btn btn-primary btn-lg w-100">{{ __('Buat Akun') }}</button>
    </form>

    <p class="text-center text-muted mt-4 mb-0">{{ __('Sudah punya akun?') }} <a href="{{ route('login') }}" class="fw-semibold">{{ __('Masuk') }}</a></p>
@endsection

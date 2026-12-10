@extends('front.layout.auth')

@section('title', __('Reset Password'))
@section('robots', 'noindex, nofollow')
@section('auth_visual_title', __('Satu langkah lagi.'))
@section('auth_visual_text', __('Buat kata sandi baru yang kuat, minimal 8 karakter.'))

@section('auth_form')
    <div class="feature-icon"><i class="fas fa-lock"></i></div>
    <h1>{{ __('Atur ulang kata sandi') }}</h1>
    <p class="text-muted mb-4">{{ __('Untuk akun') }} <b class="text-ink">{{ $email }}</b></p>

    <form method="POST" action="{{ route('reset_password_submit', [$token, $email]) }}" class="d-grid gap-3">
        @csrf
        <div>
            <label for="password" class="form-label">{{ __('Kata sandi baru') }}</label>
            <div class="password-wrap">
                <input type="password" class="form-control" id="password" name="password" required autofocus autocomplete="new-password" minlength="8">
                <button type="button" class="toggle-password" aria-label="{{ __('Tampilkan kata sandi') }}" aria-pressed="false"><i class="far fa-eye"></i></button>
            </div>
        </div>
        <div>
            <label for="confirm_password" class="form-label">{{ __('Ulangi kata sandi baru') }}</label>
            <div class="password-wrap">
                <input type="password" class="form-control" id="confirm_password" name="confirm_password" required autocomplete="new-password">
                <button type="button" class="toggle-password" aria-label="{{ __('Tampilkan kata sandi') }}" aria-pressed="false"><i class="far fa-eye"></i></button>
            </div>
        </div>
        <button type="submit" class="btn btn-primary btn-lg w-100">{{ __('Simpan Kata Sandi') }}</button>
    </form>
@endsection

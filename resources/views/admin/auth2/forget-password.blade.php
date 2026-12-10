@extends('admin.auth2.layout')

@section('title', 'Lupa Kata Sandi')

@section('auth_content')
    <h1>Lupa kata sandi?</h1>
    <p class="text-muted">Masukkan email admin, kami kirimkan tautan untuk mengatur ulang kata sandi.</p>

    <form method="POST" action="{{ route('admin_forget_password_submit') }}" class="d-grid gap-3">
        @csrf
        <div>
            <label for="email" class="form-label">Email</label>
            <input type="email" class="form-control" id="email" name="email" value="{{ old('email') }}" placeholder="admin@email.com" autocomplete="username" required autofocus>
        </div>
        <button type="submit" class="btn btn-primary btn-lg w-100">Kirim Tautan Reset</button>
        <a href="{{ route('admin_login') }}" class="text-center small fw-semibold"><i class="fas fa-arrow-left me-1"></i> Kembali ke halaman masuk</a>
    </form>
@endsection

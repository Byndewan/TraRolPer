@extends('admin.auth2.layout')

@section('title', 'Masuk')

@section('auth_content')
    <h1>Masuk ke panel admin</h1>
    <p class="text-muted">Kelola paket, booking, dan konten situs.</p>

    <form method="POST" action="{{ route('admin_login_submit') }}" class="d-grid gap-3">
        @csrf
        <div>
            <label for="email" class="form-label">Email</label>
            <input type="email" class="form-control" id="email" name="email" value="{{ old('email') }}" placeholder="admin@email.com" autocomplete="username" required autofocus>
        </div>
        <div>
            <div class="d-flex justify-content-between align-items-baseline">
                <label for="password" class="form-label">Kata Sandi</label>
                <a href="{{ route('admin_forget_password') }}" class="small fw-semibold">Lupa kata sandi?</a>
            </div>
            <div class="adm-pass">
                <input type="password" class="form-control" id="password" name="password" autocomplete="current-password" required>
                <button type="button" class="toggle" aria-label="Tampilkan kata sandi" aria-pressed="false"><i class="far fa-eye"></i></button>
            </div>
        </div>
        <button type="submit" class="btn btn-primary btn-lg w-100 mt-1">Masuk</button>
    </form>
@endsection

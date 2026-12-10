@extends('admin.auth2.layout')

@section('title', 'Atur Ulang Kata Sandi')

@section('auth_content')
    <h1>Atur ulang kata sandi</h1>
    <p class="text-muted">Buat kata sandi baru yang kuat, minimal 8 karakter.</p>

    <form method="POST" action="{{ route('admin_reset_password_submit', [$token, $email]) }}" class="d-grid gap-3">
        @csrf
        <div>
            <label for="password" class="form-label">Kata sandi baru</label>
            <div class="adm-pass">
                <input type="password" class="form-control" id="password" name="password" autocomplete="new-password" required autofocus>
                <button type="button" class="toggle" aria-label="Tampilkan kata sandi" aria-pressed="false"><i class="far fa-eye"></i></button>
            </div>
        </div>
        <div>
            <label for="confirm_password" class="form-label">Ulangi kata sandi</label>
            <div class="adm-pass">
                <input type="password" class="form-control" id="confirm_password" name="confirm_password" autocomplete="new-password" required>
                <button type="button" class="toggle" aria-label="Tampilkan kata sandi" aria-pressed="false"><i class="far fa-eye"></i></button>
            </div>
        </div>
        <button type="submit" class="btn btn-primary btn-lg w-100">Simpan Kata Sandi</button>
    </form>
@endsection

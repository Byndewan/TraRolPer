@extends('admin.layout.master')

@section('main_content')
    <main class="adm-auth">
        <div class="adm-auth-card">
            <div class="adm-auth-brand">
                <span class="adm-brand-mark"><i class="fas fa-mountain"></i></span>
                <span class="adm-brand-text">Trip<span>Summit</span></span>
                <small>Admin</small>
            </div>
            @yield('auth_content')
        </div>
        <p class="adm-auth-foot">&copy; {{ date('Y') }} TripSummit &middot; <a href="{{ url('/') }}">Kembali ke situs</a></p>
    </main>
@endsection

@push('scripts')
    <script>
        document.querySelectorAll('.adm-pass .toggle').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var input = btn.parentElement.querySelector('input');
                var show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                btn.setAttribute('aria-pressed', show);
                btn.querySelector('i').className = show ? 'far fa-eye-slash' : 'far fa-eye';
            });
        });
    </script>
@endpush

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="UTF-8">
    <meta content="width=device-width, initial-scale=1, shrink-to-fit=no" name="viewport">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#0f766e">

    <link rel="icon" type="image/png" href="{{ asset('uploads/favicon.png') }}">

    <title>@yield('title', 'Admin') | TripSummit Admin</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="{{ asset('dist/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('dist/css/font_awesome_5_free.min.css') }}">
    <link rel="stylesheet" href="{{ asset('dist/css/select2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('dist/css/bootstrap-tagsinput.css') }}">
    <link rel="stylesheet" href="{{ asset('dist/css/duotone-dark.css') }}">
    <link rel="stylesheet" href="{{ asset('dist/css/dataTables.bootstrap4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('dist/css/fontawesome-iconpicker.min.css') }}">
    <link rel="stylesheet" href="{{ asset('dist/css/bootstrap4-toggle.min.css') }}">
    <link rel="stylesheet" href="{{ asset('dist/css/style.css') }}">
    <link rel="stylesheet" href="{{ asset('dist/css/components.css') }}">
    <link rel="stylesheet" href="{{ asset('dist/css/air-datepicker.min.css') }}">
    <link rel="stylesheet" href="{{ asset('dist/css/spacing.css') }}">
    <link rel="stylesheet" href="{{ asset('dist/css/custom.css') }}">
    <link rel="stylesheet" href="{{ asset('dist/css/admin-theme.css') }}?v={{ @filemtime(public_path('dist/css/admin-theme.css')) }}">
    @stack('styles')

    <script src="{{ asset('dist/js/jquery-3.7.0.min.js') }}"></script>
    <script src="{{ asset('dist/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('dist/js/popper.min.js') }}"></script>
    <script src="{{ asset('dist/js/tooltip.js') }}"></script>
    <script src="{{ asset('dist/js/jquery.nicescroll.min.js') }}"></script>
    <script src="{{ asset('dist/js/moment.min.js') }}"></script>
    <script src="{{ asset('dist/js/stisla.js') }}"></script>
    <script src="{{ asset('dist/js/jscolor.js') }}"></script>
    <script src="{{ asset('dist/js/bootstrap-tagsinput.min.js') }}"></script>
    <script src="{{ asset('dist/js/select2.full.min.js') }}"></script>
    <script src="{{ asset('dist/js/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('dist/js/dataTables.bootstrap4.min.js') }}"></script>
    <script src="{{ asset('dist/js/fontawesome-iconpicker.js') }}"></script>
    <script src="{{ asset('dist/js/air-datepicker.min.js') }}"></script>
    <script src="{{ asset('dist/tinymce/tinymce.min.js') }}"></script>
    <script src="{{ asset('dist/js/bootstrap4-toggle.min.js') }}"></script>
</head>

<body>
    <div id="app">
        <div class="main-wrapper">

            @yield('main_content')
            @if (auth('admin')->check())
                <footer class="adm-footer">
                    <span>&copy; {{ date('Y') }} TripSummit &middot; Panel Admin</span>
                    <span>Laravel {{ app()->version() }}</span>
                </footer>
            @endif

        </div>
    </div>

    <script src="{{ asset('dist/js/scripts.js') }}"></script>
    <script src="{{ asset('dist/js/custom.js') }}"></script>
    @php
        $toasts = [];
        foreach ($errors->all() as $e) { $toasts[] = ['error', $e]; }
        if (session('success')) { $toasts[] = ['success', session('success')]; }
        if (session('error')) { $toasts[] = ['error', session('error')]; }
    @endphp
    @if ($toasts)
        <div class="adm-toasts" role="status" aria-live="polite">
            @foreach ($toasts as [$type, $msg])
                <div class="adm-toast {{ $type === 'error' ? 'is-error' : '' }}">
                    <span class="t-icon"><i class="fas {{ $type === 'error' ? 'fa-exclamation' : 'fa-check' }}"></i></span>
                    <div class="t-body">{{ $msg }}</div>
                    <button type="button" class="t-close" aria-label="Tutup"><i class="fas fa-times"></i></button>
                </div>
            @endforeach
        </div>
    @endif
    <script>
        (function () {
            // Judul tab mengikuti judul halaman
            var h = document.querySelector('.section-header h1');
            if (h && h.textContent.trim()) {
                document.title = h.textContent.trim() + ' | TripSummit Admin';
                var t = document.getElementById('admPageTitle');
                if (t) t.textContent = h.textContent.trim();
            }
            // Toast
            document.querySelectorAll('.adm-toast').forEach(function (el, i) {
                var close = function () { el.classList.add('is-leaving'); setTimeout(function () { el.remove(); }, 300); };
                el.querySelector('.t-close').addEventListener('click', close);
                setTimeout(close, 5000 + i * 600);
            });
        })();
    </script>
    @stack('scripts')
</body>

</html>

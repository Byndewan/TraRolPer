<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#0f766e">
    <title>@yield('code') &middot; @yield('title') | TripSummit</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('dist/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('dist-front/css/all.css') }}">
    <link rel="stylesheet" href="{{ asset('dist-front/css/app.css') }}">
</head>
<body>
    <main class="error-page">
        <div style="max-width:560px">
            <a href="{{ url('/') }}" class="brand justify-content-center mb-4" aria-label="TripSummit">
                <span class="brand-mark" aria-hidden="true"><i class="fas fa-mountain"></i></span>
                <span class="brand-text">Trip<span>Summit</span></span>
            </a>
            <div class="feature-icon mx-auto mb-3"><i class="@yield('icon', 'fas fa-compass')"></i></div>
            <div class="error-code">@yield('code')</div>
            <h1 class="h3 fw-bold mt-2">@yield('title')</h1>
            <p class="text-muted mb-4">@yield('message')</p>
            <div class="d-flex flex-wrap gap-2 justify-content-center">
                @hasSection('actions')
                    @yield('actions')
                @else
                    <a href="{{ url('/') }}" class="btn btn-primary btn-lg"><i class="fas fa-home me-2"></i>{{ __('Kembali ke Beranda') }}</a>
                    <button type="button" class="btn btn-ghost btn-lg" onclick="history.length > 1 ? history.back() : location.assign('{{ url('/') }}')"><i class="fas fa-arrow-left me-2"></i>{{ __('Halaman Sebelumnya') }}</button>
                @endif
            </div>
        </div>
    </main>
</body>
</html>

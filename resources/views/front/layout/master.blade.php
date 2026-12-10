<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0f766e">
    @php
        // @section('x', $nilai) sudah di-escape Blade; decode dulu agar tidak ter-escape dua kali di bawah
        $seoSection = fn ($name) => trim(html_entity_decode($__env->yieldContent($name), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $seoTitle = $seoSection('title');
        $seoTitle = $seoTitle !== '' ? $seoTitle . ' | TripSummit' : 'TripSummit — ' . __('Paket Wisata & Tur Terpercaya');
        $seoDescription = \Illuminate\Support\Str::limit(
            trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($seoSection('meta_description')), ENT_QUOTES | ENT_HTML5, 'UTF-8')))
            ?: __('Pesan paket wisata, jelajahi destinasi, dan rencanakan perjalanan Anda bersama TripSummit.'), 160);
        $seoImage = $seoSection('og_image') ?: asset('uploads/' . ($setting->banner ?: $setting->logo));
    @endphp
    <title>{{ $seoTitle }}</title>
    <meta name="description" content="{{ $seoDescription }}">
    <meta name="robots" content="@yield('robots', 'index, follow')">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta property="og:site_name" content="TripSummit">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:title" content="{{ $seoTitle }}">
    <meta property="og:description" content="{{ $seoDescription }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ $seoImage }}">
    <meta property="og:locale" content="{{ app()->getLocale() === 'en' ? 'en_US' : 'id_ID' }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $seoTitle }}">
    <meta name="twitter:description" content="{{ $seoDescription }}">
    <meta name="twitter:image" content="{{ $seoImage }}">
    @stack('head')

    @if ($setting->favicon && file_exists(public_path('uploads/' . $setting->favicon)))
        <link rel="icon" type="image/png" href="{{ asset('uploads/' . $setting->favicon) }}">
    @endif

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="{{ asset('dist/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('dist-front/css/all.css') }}">
    <link rel="stylesheet" href="{{ asset('dist-front/css/magnific-popup.css') }}">
    <link rel="stylesheet" href="{{ asset('dist-front/css/app.css') }}?v={{ filemtime(public_path('dist-front/css/app.css')) }}">
    @stack('styles')

    <script src="{{ asset('dist-front/js/jquery-3.6.1.min.js') }}"></script>
</head>

<body class="has-tabbar @yield('body_class')">
    <a href="#main" class="skip-link">{{ __('Langsung ke konten') }}</a>

    @include('front.layout.nav')

    <main id="main">
        @yield('main_content')
    </main>

    @include('front.layout.footer')

    {{-- Tab bar mobile --}}
    @php $u = Auth::guard('web')->check(); @endphp
    <nav class="mobile-tabbar" aria-label="{{ __('Navigasi cepat') }}">
        <ul>
            <li><a href="{{ route('home') }}" class="{{ Route::is('home') ? 'active' : '' }}"><i class="fas fa-home"></i>{{ __('Beranda') }}</a></li>
            <li><a href="{{ route('packages') }}" class="{{ Route::is('packages', 'package') ? 'active' : '' }}"><i class="fas fa-suitcase-rolling"></i>{{ __('Paket') }}</a></li>
            <li><a href="{{ route('search') }}" class="{{ Route::is('search') ? 'active' : '' }}"><i class="fas fa-search"></i>{{ __('Cari') }}</a></li>
            <li><a href="{{ $u ? route('user_booking') : route('login') }}" class="{{ Route::is('user_booking', 'user_invoice') ? 'active' : '' }}"><i class="fas fa-ticket-alt"></i>{{ __('Booking') }}</a></li>
            <li><a href="{{ $u ? route('user_dashboard') : route('login') }}" class="{{ Route::is('user_dashboard', 'user_profile', 'user_wishlist', 'user_message', 'user_review', 'login', 'registration') ? 'active' : '' }}"><i class="far fa-user-circle"></i>{{ __('Akun') }}</a></li>
        </ul>
    </nav>

    <button type="button" class="to-top" aria-label="{{ __('Kembali ke atas') }}"><i class="fas fa-arrow-up"></i></button>

    {{-- Notifikasi: dirender di server (teks ter-escape), ditutup otomatis oleh app.js --}}
    @php
        $toasts = [];
        foreach ($errors->all() as $e) { $toasts[] = ['error', $e]; }
        if (session('success')) { $toasts[] = ['success', session('success')]; }
        if (session('info')) { $toasts[] = ['info', session('info')]; }
        if (session('error')) { $toasts[] = ['error', session('error')]; }
    @endphp
    <div class="toast-stack" role="status" aria-live="polite">
        @foreach (array_slice($toasts, 0, 4) as [$type, $msg])
            <div class="ts-toast {{ $type }}">
                <span class="t-icon"><i class="fas {{ ['success' => 'fa-check', 'info' => 'fa-info'][$type] ?? 'fa-exclamation' }}"></i></span>
                <div class="t-body">{{ $msg }}</div>
                <button type="button" class="t-close" aria-label="{{ __('Tutup') }}"><i class="fas fa-times"></i></button>
            </div>
        @endforeach
    </div>

    <script src="{{ asset('dist/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('dist-front/js/jquery.magnific-popup.min.js') }}"></script>
    <script src="{{ asset('dist-front/js/app.js') }}?v={{ filemtime(public_path('dist-front/js/app.js')) }}"></script>
    @stack('scripts')
    @yield('scripts')
</body>

</html>

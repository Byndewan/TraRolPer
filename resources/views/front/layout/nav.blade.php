@php
    $authUser = Auth::guard('web')->user();
    $navItems = [
        ['route' => 'home', 'label' => __('Beranda'), 'icon' => 'fas fa-home'],
        ['route' => 'destinations', 'label' => __('Destinasi'), 'icon' => 'fas fa-map-marked-alt', 'also' => ['destination']],
        ['route' => 'packages', 'label' => __('Paket'), 'icon' => 'fas fa-suitcase-rolling', 'also' => ['package']],
        ['route' => 'blog', 'label' => __('Blog'), 'icon' => 'fas fa-feather-alt', 'also' => ['post', 'category']],
        ['route' => 'about', 'label' => __('Tentang'), 'icon' => 'fas fa-info-circle'],
        ['route' => 'contact', 'label' => __('Kontak'), 'icon' => 'fas fa-headset'],
    ];
    $isActive = fn ($item) => Route::is($item['route']) || (isset($item['also']) && Route::is(...$item['also']));
    $initial = $authUser ? mb_strtoupper(mb_substr($authUser->name, 0, 1)) : '';
@endphp

<div class="site-topbar">
    <div class="container">
        <div class="tb-group">
            @if ($setting->top_bar_phone)
                <a href="tel:{{ preg_replace('/[^0-9+]/', '', $setting->top_bar_phone) }}"><i class="fas fa-phone-alt"></i>{{ $setting->top_bar_phone }}</a>
            @endif
            @if ($setting->top_bar_email)
                <a href="mailto:{{ $setting->top_bar_email }}"><i class="fas fa-envelope"></i>{{ $setting->top_bar_email }}</a>
            @endif
        </div>
        <div class="tb-group">
            <a href="{{ route('faq') }}">{{ __('Bantuan') }}</a>
            @include('front.partials.lang_switch')
        </div>
    </div>
</div>

<header class="site-header" id="top">
    <div class="container">
        @include('front.partials.brand')

        <nav aria-label="{{ __('Navigasi utama') }}" class="d-none d-lg-block mx-auto">
            <ul class="main-nav">
                @foreach ($navItems as $item)
                    <li><a href="{{ route($item['route']) }}" class="{{ $isActive($item) ? 'active' : '' }}" @if ($isActive($item)) aria-current="page" @endif>{{ $item['label'] }}</a></li>
                @endforeach
            </ul>
        </nav>

        <div class="header-actions">
            <a href="{{ route('search') }}" class="btn btn-icon" aria-label="{{ __('Cari') }}" title="{{ __('Cari') }}"><i class="fas fa-search"></i></a>

            @if ($authUser)
                <div class="dropdown d-none d-lg-flex">
                    <button class="user-menu-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        @if ($authUser->photo)
                            <img src="{{ asset('uploads/' . $authUser->photo) }}" alt="" class="avatar avatar-sm">
                        @else
                            <span class="avatar avatar-sm">{{ $initial }}</span>
                        @endif
                        <span class="text-truncate" style="max-width:120px">{{ \Illuminate\Support\Str::words($authUser->name, 1, '') }}</span>
                        <i class="fas fa-chevron-down small text-muted"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="{{ route('user_dashboard') }}"><i class="fas fa-th-large"></i>{{ __('Dashboard') }}</a></li>
                        <li><a class="dropdown-item" href="{{ route('user_booking') }}"><i class="fas fa-ticket-alt"></i>{{ __('Booking Saya') }}</a></li>
                        <li><a class="dropdown-item" href="{{ route('user_wishlist') }}"><i class="far fa-heart"></i>{{ __('Wishlist') }}</a></li>
                        <li><a class="dropdown-item" href="{{ route('user_message') }}"><i class="far fa-comments"></i>{{ __('Obrolan') }}</a></li>
                        <li><a class="dropdown-item" href="{{ route('user_profile') }}"><i class="far fa-user"></i>{{ __('Profil') }}</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="{{ route('logout') }}"><i class="fas fa-sign-out-alt text-danger"></i>{{ __('Keluar') }}</a></li>
                    </ul>
                </div>
            @else
                <a href="{{ route('login') }}" class="btn btn-ghost btn-sm d-none d-lg-flex">{{ __('Masuk') }}</a>
                <a href="{{ route('registration') }}" class="btn btn-primary btn-sm d-none d-lg-flex">{{ __('Daftar') }}</a>
            @endif

            <button class="btn btn-icon nav-toggle" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileMenu"
                aria-controls="mobileMenu" aria-label="{{ __('Buka menu') }}">
                <i class="fas fa-bars"></i>
            </button>
        </div>
    </div>
</header>

{{-- Menu mobile --}}
<div class="offcanvas offcanvas-end" tabindex="-1" id="mobileMenu" aria-labelledby="mobileMenuLabel">
    <div class="offcanvas-header">
        <div id="mobileMenuLabel">@include('front.partials.brand')</div>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="{{ __('Tutup') }}"></button>
    </div>
    <div class="offcanvas-body d-flex flex-column">
        @if ($authUser)
            <a href="{{ route('user_dashboard') }}" class="d-flex align-items-center gap-3 p-3 rounded-lg bg-subtle mb-3 text-reset">
                @if ($authUser->photo)
                    <img src="{{ asset('uploads/' . $authUser->photo) }}" alt="" class="avatar">
                @else
                    <span class="avatar">{{ $initial }}</span>
                @endif
                <span class="min-w-0">
                    <b class="d-block text-ink text-truncate">{{ $authUser->name }}</b>
                    <span class="small text-muted">{{ __('Lihat dashboard') }}</span>
                </span>
            </a>
        @endif

        <ul class="mobile-nav">
            @foreach ($navItems as $item)
                <li><a href="{{ route($item['route']) }}" class="{{ $isActive($item) ? 'active' : '' }}"><i class="{{ $item['icon'] }}"></i>{{ $item['label'] }}</a></li>
            @endforeach
            <li><a href="{{ route('team_members') }}" class="{{ Route::is('team_members', 'team_member') ? 'active' : '' }}"><i class="fas fa-users"></i>{{ __('Tim') }}</a></li>
            <li><a href="{{ route('faq') }}" class="{{ Route::is('faq') ? 'active' : '' }}"><i class="far fa-question-circle"></i>{{ __('Pertanyaan Umum') }}</a></li>
        </ul>

        <div class="mt-auto pt-4">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <span class="small fw-semibold text-muted">{{ __('Bahasa') }}</span>
                @include('front.partials.lang_switch', ['light' => true])
            </div>
            @if ($authUser)
                <a href="{{ route('logout') }}" class="btn btn-danger w-100"><i class="fas fa-sign-out-alt"></i>{{ __('Keluar') }}</a>
            @else
                <div class="d-grid gap-2">
                    <a href="{{ route('registration') }}" class="btn btn-primary">{{ __('Daftar Gratis') }}</a>
                    <a href="{{ route('login') }}" class="btn btn-ghost">{{ __('Masuk') }}</a>
                </div>
            @endif
        </div>
    </div>
</div>

@php
    $u = Auth::guard('web')->user();
    $menu = [
        ['user_dashboard', ['user_dashboard'], 'fas fa-th-large', __('Dashboard')],
        ['user_booking', ['user_booking', 'user_invoice'], 'fas fa-suitcase-rolling', __('Pemesanan')],
        ['user_wishlist', ['user_wishlist'], 'far fa-heart', __('Wishlist')],
        ['user_message', ['user_message'], 'far fa-comments', __('Obrolan')],
        ['user_review', ['user_review'], 'far fa-star', __('Ulasan')],
        ['user_profile', ['user_profile'], 'far fa-user-circle', __('Ubah Profil')],
    ];
@endphp
<nav class="panel-nav" aria-label="{{ __('Menu akun') }}">
    <div class="panel-user">
        @if ($u->photo)
            <img src="{{ asset('uploads/' . $u->photo) }}" alt="" class="avatar avatar-lg">
        @else
            <span class="avatar avatar-lg">{{ mb_strtoupper(mb_substr($u->name, 0, 1)) }}</span>
        @endif
        <div class="min-w-0">
            <b>{{ $u->name }}</b>
            <span>{{ $u->email }}</span>
        </div>
    </div>
    <ul class="panel-menu">
        @foreach ($menu as [$route, $active, $icon, $label])
            <li>
                <a href="{{ route($route) }}" class="{{ Route::is(...$active) ? 'active' : '' }}" @if (Route::is(...$active)) aria-current="page" @endif>
                    <i class="{{ $icon }}"></i>{{ $label }}
                </a>
            </li>
        @endforeach
        <li class="logout"><a href="{{ route('logout') }}"><i class="fas fa-sign-out-alt"></i>{{ __('Keluar') }}</a></li>
    </ul>
</nav>

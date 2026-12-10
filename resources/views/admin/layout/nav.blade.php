@php $adm = Auth::guard('admin')->user(); @endphp
<div class="navbar-bg"></div>
<nav class="navbar navbar-expand-lg main-navbar">
    <a href="#" data-toggle="sidebar" class="adm-icon-btn" aria-label="Buka/tutup menu"><i class="fas fa-bars"></i></a>
    <p class="adm-page-title" id="admPageTitle"></p>
    <ul class="adm-nav-right">
        <li>
            <a href="{{ url('/') }}" target="_blank" rel="noopener" class="adm-site-link"><i class="fas fa-external-link-alt"></i><span>Lihat Situs</span></a>
        </li>
        <li class="dropdown">
            <a class="adm-user-btn dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                @if ($adm->photo && file_exists(public_path('uploads/' . $adm->photo)))
                    <img alt="" src="{{ asset('uploads/' . $adm->photo) }}" class="adm-avatar">
                @else
                    <span class="adm-avatar">{{ mb_strtoupper(mb_substr($adm->name, 0, 1)) }}</span>
                @endif
                <span class="adm-user-name">{{ \Illuminate\Support\Str::limit($adm->name, 18) }}</span>
                <i class="fas fa-chevron-down" style="font-size:.65rem;color:var(--ts-faint)"></i>
            </a>
            <ul class="dropdown-menu dropdown-menu-end">
                <li class="adm-dd-head">
                    <b>{{ $adm->name }}</b>
                    <span>{{ $adm->email }}</span>
                </li>
                <li><a class="dropdown-item" href="{{ route('admin_profile') }}"><i class="far fa-user"></i> Ubah Profil</a></li>
                <li><a class="dropdown-item" href="{{ url('/') }}" target="_blank" rel="noopener"><i class="fas fa-globe-asia"></i> Halaman Utama</a></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item text-danger" href="{{ route('admin_logout') }}"><i class="fas fa-sign-out-alt"></i> Keluar</a></li>
            </ul>
        </li>
    </ul>
</nav>

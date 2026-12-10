@php
    $adm = auth('admin')->user();
    $can = fn (...$perms) => $adm && collect($perms)->contains(fn ($p) => $adm->can($p));
    $pendingReviews = $can('lihat.ulasan') ? \App\Models\Review::where('status', \App\Models\Review::PENDING)->count() : 0;
    $bookingActions = $can('lihat.infoPemesanan') ? \App\Models\Booking::needsAction()->count() : 0;

    // [judul grup => [item...]]; item: label, icon, perm (array), route|url, active (pola nama route / path), children, count
    $groups = [
        'Utama' => [
            ['label' => 'Dashboard', 'icon' => 'fas fa-th-large', 'perm' => ['lihat.dashboard'], 'route' => 'admin_dashboard', 'active' => ['admin_dashboard']],
            ['label' => 'Pemesanan', 'icon' => 'fas fa-receipt', 'perm' => ['lihat.infoPemesanan'], 'route' => 'admin_booking_index', 'active' => ['admin_booking_index', 'admin_booking_show', 'admin_booking_trash', 'admin_booking_create', 'admin_booking_manifest'], 'count' => $bookingActions, 'countTitle' => 'Perlu tindakan: konfirmasi tunai & refund'],
            ['label' => 'Laporan Pemesanan', 'icon' => 'fas fa-chart-line', 'perm' => ['lihat.laporan'], 'route' => 'admin.laporan.pemesanan', 'active' => ['admin.laporan.*']],
        ],
        'Katalog Wisata' => [
            ['label' => 'Destinasi', 'icon' => 'fas fa-map-marked-alt', 'perm' => ['lihat.destinasi'], 'route' => 'admin_destination_index', 'active' => ['admin_destination_*', 'destination_*']],
            ['label' => 'Paket', 'icon' => 'fas fa-suitcase-rolling', 'perm' => ['lihat.paket'], 'route' => 'admin_package_index', 'active' => ['admin_package_*', 'package_*']],
            ['label' => 'Tur & Jadwal', 'icon' => 'far fa-calendar-alt', 'perm' => ['lihat.tur'], 'route' => 'admin_tour_index', 'active' => ['admin_tour_*']],
            ['label' => 'Voucher', 'icon' => 'fas fa-ticket-alt', 'perm' => ['lihat.voucher'], 'route' => 'admin_voucher_index', 'active' => ['admin_voucher_*']],
            ['label' => 'Fitur', 'icon' => 'fas fa-star-of-life', 'perm' => ['lihat.fitur'], 'route' => 'admin_feature_index', 'active' => ['admin_feature_*']],
        ],
        'Pelanggan' => [
            ['label' => 'Ulasan', 'icon' => 'far fa-star', 'perm' => ['lihat.ulasan'], 'route' => 'admin_review_index', 'active' => ['admin_review_*'], 'count' => $pendingReviews, 'countTitle' => 'Menunggu moderasi'],
            ['label' => 'Pengguna', 'icon' => 'fas fa-user-friends', 'perm' => ['lihat.pengguna', 'lihat.message.pengguna'], 'children' => [
                ['label' => 'Semua Pengguna', 'perm' => ['lihat.pengguna'], 'route' => 'admin_users', 'active' => ['admin_users', 'admin_user_*']],
                ['label' => 'Obrolan', 'perm' => ['lihat.message.pengguna'], 'route' => 'admin_message', 'active' => ['admin_message*']],
            ]],
            ['label' => 'Pengikut', 'icon' => 'far fa-envelope-open', 'perm' => ['lihat.pengikut', 'lihat.kirimEmail'], 'children' => [
                ['label' => 'Semua Pengikut', 'perm' => ['lihat.pengikut'], 'route' => 'admin_subscribers', 'active' => ['admin_subscribers', 'admin_subscriber_trash*']],
                ['label' => 'Kirim Email', 'perm' => ['lihat.kirimEmail'], 'route' => 'admin_subscriber_send_email', 'active' => ['admin_subscriber_send_email*']],
            ]],
        ],
        'Konten Situs' => [
            ['label' => 'Slider', 'icon' => 'far fa-images', 'perm' => ['lihat.slider'], 'route' => 'admin_slider_index', 'active' => ['admin_slider_*']],
            ['label' => 'Halaman Utama', 'icon' => 'fas fa-home', 'perm' => ['lihat.beranda'], 'route' => 'admin_home_page_item_index', 'active' => ['admin_home_page_item_*']],
            ['label' => 'Selamat Datang', 'icon' => 'fas fa-door-open', 'perm' => ['lihat.welcome'], 'route' => 'admin_welcome_item_index', 'active' => ['admin_welcome_item_*']],
            ['label' => 'Tentang', 'icon' => 'far fa-address-card', 'perm' => ['lihat.tentang'], 'route' => 'admin_about_item_index', 'active' => ['admin_about_item_*']],
            ['label' => 'Counter', 'icon' => 'fas fa-sort-numeric-up', 'perm' => ['lihat.counter'], 'route' => 'admin_counter_item_index', 'active' => ['admin_counter_item_*']],
            ['label' => 'Kontak', 'icon' => 'far fa-address-book', 'perm' => ['lihat.kontak'], 'route' => 'admin_contact_item_index', 'active' => ['admin_contact_item_*']],
            ['label' => 'Blog', 'icon' => 'far fa-newspaper', 'perm' => ['lihat.blogKategori', 'lihat.blogPost', 'lihat.commentBlog'], 'children' => [
                ['label' => 'Kategori', 'perm' => ['lihat.blogKategori'], 'route' => 'admin_blog_category_index', 'active' => ['admin_blog_category_*']],
                ['label' => 'Postingan', 'perm' => ['lihat.blogPost'], 'route' => 'admin_post_index', 'active' => ['admin_post_*', 'admin_blog_trash*']],
                ['label' => 'Komentar', 'perm' => ['lihat.commentBlog'], 'route' => 'comment.index', 'active' => ['comment.*']],
            ]],
            ['label' => 'Testimoni', 'icon' => 'far fa-comment-dots', 'perm' => ['lihat.testimoni'], 'route' => 'admin_testimonial_index', 'active' => ['admin_testimonial_*']],
            ['label' => 'Pertanyaan (FAQ)', 'icon' => 'far fa-question-circle', 'perm' => ['lihat.pertanyaan'], 'route' => 'admin_faq_index', 'active' => ['admin_faq_*']],
            ['label' => 'Anggota Tim', 'icon' => 'fas fa-users', 'perm' => ['lihat.anggota'], 'route' => 'admin_team_member_index', 'active' => ['admin_team_member_*']],
            ['label' => 'Sponsor', 'icon' => 'far fa-handshake', 'perm' => ['lihat.sponsor'], 'route' => 'sponsor_index', 'active' => ['sponsor_*', 'admin_sponsor_*']],
            ['label' => 'Ketentuan & Privasi', 'icon' => 'fas fa-file-contract', 'perm' => ['lihat.privacy.policy'], 'route' => 'admin_term_privacy_item_index', 'active' => ['admin_term_privacy_item_*']],
        ],
        'Sistem' => [
            ['label' => 'Pengaturan', 'icon' => 'fas fa-sliders-h', 'perm' => ['lihat.pengaturan'], 'route' => 'admin_setting_index', 'active' => ['admin_setting_*']],
            ['label' => 'Admin & Perizinan', 'icon' => 'fas fa-user-shield', 'perm' => ['Perizinan'], 'children' => [
                ['label' => 'Kelola Admin', 'perm' => ['Perizinan'], 'route' => 'admin_admins', 'active' => ['admin_admins', 'admin_admin_*']],
                ['label' => 'Peran & Perizinan', 'perm' => ['Perizinan'], 'route' => 'roles.index', 'active' => ['roles.*', 'permissions.*']],
                ['label' => 'Kelola Akses', 'perm' => ['Perizinan'], 'route' => 'assign.role.form', 'active' => ['assign.role.*']],
            ]],
            ['label' => 'Log Admin', 'icon' => 'fas fa-history', 'perm' => ['lihat.logAktivitas.admin'], 'url' => 'admin/log/activity/admin'],
            ['label' => 'Log Pengguna', 'icon' => 'fas fa-clipboard-list', 'perm' => ['lihat.logAktivitas.user'], 'url' => 'admin/log/activity/user'],
        ],
    ];

    $href = fn ($i) => isset($i['url']) ? url($i['url']) : route($i['route']);
    $isActive = fn ($i) => isset($i['url']) ? Request::is($i['url']) : Route::is(...($i['active'] ?? [$i['route']]));
@endphp
<div class="main-sidebar">
    <aside id="sidebar-wrapper">
        <div class="sidebar-brand">
            <a href="{{ route('admin_dashboard') }}">
                <span class="adm-brand-mark"><i class="fas fa-mountain"></i></span>
                <span class="adm-brand-text">Trip<span>Summit</span></span>
                <small>Admin</small>
            </a>
        </div>
        <div class="sidebar-brand sidebar-brand-sm">
            <a href="{{ route('admin_dashboard') }}" aria-label="TripSummit Admin"><span class="adm-brand-mark"><i class="fas fa-mountain"></i></span></a>
        </div>

        <ul class="sidebar-menu">
            @foreach ($groups as $title => $items)
                @php $visible = array_values(array_filter($items, fn ($i) => $can(...$i['perm']))); @endphp
                @continue(empty($visible))
                <li class="menu-header">{{ $title }}</li>
                @foreach ($visible as $item)
                    @if (!empty($item['children']))
                        @php
                            $kids = array_values(array_filter($item['children'], fn ($c) => $can(...$c['perm'])));
                            $open = collect($kids)->contains(fn ($c) => $isActive($c));
                        @endphp
                        <li class="nav-item dropdown {{ $open ? 'active' : '' }}">
                            <a href="#" class="nav-link has-dropdown"><i class="{{ $item['icon'] }}"></i><span>{{ $item['label'] }}</span></a>
                            <ul class="dropdown-menu">
                                @foreach ($kids as $kid)
                                    <li class="{{ $isActive($kid) ? 'active' : '' }}">
                                        <a class="nav-link" href="{{ $href($kid) }}"><i class="fas fa-angle-right"></i><span>{{ $kid['label'] }}</span></a>
                                    </li>
                                @endforeach
                            </ul>
                        </li>
                    @else
                        <li class="{{ $isActive($item) ? 'active' : '' }}">
                            <a class="nav-link" href="{{ $href($item) }}" @if ($isActive($item)) aria-current="page" @endif>
                                <i class="{{ $item['icon'] }}"></i><span class="adm-label">{{ $item['label'] }}</span>
                                @if (!empty($item['count']))
                                    <span class="adm-count" title="{{ $item['countTitle'] ?? '' }}">{{ $item['count'] > 99 ? '99+' : $item['count'] }}</span>
                                @endif
                            </a>
                        </li>
                    @endif
                @endforeach
            @endforeach
        </ul>
    </aside>
</div>

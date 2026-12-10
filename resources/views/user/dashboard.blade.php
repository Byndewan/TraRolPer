@extends('user.layout.panel')

@section('title', __('Dashboard'))

@section('panel_content')
    @php
        $u = Auth::guard('web')->user();
        $hour = (int) now()->format('G');
        $greeting = $hour < 11 ? __('Selamat pagi') : ($hour < 15 ? __('Selamat siang') : ($hour < 18 ? __('Selamat sore') : __('Selamat malam')));
        $rp = fn ($v) => 'Rp' . number_format((float) $v, 0, ',', '.');
        $fmt = fn ($d) => $d ? \Carbon\Carbon::parse($d)->translatedFormat('d M Y') : '-';
    @endphp

    <div class="panel-title">
        <div>
            <h1>{{ $greeting }}, {{ \Illuminate\Support\Str::of($u->name)->explode(' ')->first() }}</h1>
            <p>{{ __('Ringkasan aktivitas perjalanan Anda.') }}</p>
        </div>
        <a href="{{ route('packages') }}" class="btn btn-primary"><i class="fas fa-compass me-1"></i>{{ __('Cari Paket') }}</a>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <a href="{{ route('user_booking') }}" class="stat-card">
                <span class="sc-icon tone-primary"><i class="fas fa-check-circle"></i></span>
                <div><div class="sc-num">{{ $total_completed_orders }}</div><div class="sc-lbl">{{ __('Pesanan Selesai') }}</div></div>
            </a>
        </div>
        <div class="col-6 col-xl-3">
            <a href="{{ route('user_booking') }}" class="stat-card">
                <span class="sc-icon tone-accent"><i class="far fa-clock"></i></span>
                <div><div class="sc-num">{{ $total_pending_orders }}</div><div class="sc-lbl">{{ __('Pesanan Tertunda') }}</div></div>
            </a>
        </div>
        <div class="col-6 col-xl-3">
            <a href="{{ route('user_wishlist') }}" class="stat-card">
                <span class="sc-icon tone-danger"><i class="fas fa-heart"></i></span>
                <div><div class="sc-num">{{ $total_wishlist }}</div><div class="sc-lbl">{{ __('Wishlist') }}</div></div>
            </a>
        </div>
        <div class="col-6 col-xl-3">
            <a href="{{ route('user_review') }}" class="stat-card">
                <span class="sc-icon tone-info"><i class="fas fa-star"></i></span>
                <div><div class="sc-num">{{ $total_reviews }}</div><div class="sc-lbl">{{ __('Ulasan') }}</div></div>
            </a>
        </div>
    </div>

    @if ($next_trip)
        @php
            $start = \Carbon\Carbon::parse($next_trip->tour->tour_start_date)->startOfDay();
            $daysLeft = (int) now()->startOfDay()->diffInDays($start, false);
        @endphp
        <div class="trip-hero mb-4" style="background-image:url('{{ asset('uploads/' . ($next_trip->package->featured_photo ?? $setting->banner)) }}')">
            <span class="chip chip-white align-self-start"><i class="fas fa-plane-departure text-primary"></i>{{ __('Perjalanan berikutnya') }}</span>
            <h3>{{ $next_trip->package->name ?? '-' }}</h3>
            <div class="d-flex flex-wrap align-items-end justify-content-between gap-3">
                <div>
                    <div class="small opacity-75 mb-1"><i class="far fa-calendar me-1"></i>{{ $fmt($next_trip->tour->tour_start_date) }} &ndash; {{ $fmt($next_trip->tour->tour_end_date) }}</div>
                    @if ($daysLeft > 0)
                        <div class="countdown">{{ $daysLeft }} <small>{{ __('hari lagi') }}</small></div>
                    @else
                        <div class="countdown">{{ __('Hari ini!') }}</div>
                    @endif
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('user_booking_eticket', $next_trip->id) }}" class="btn btn-white"><i class="fas fa-ticket-alt me-1"></i>{{ __('E-Ticket') }}</a>
                    <a href="{{ route('user_invoice', $next_trip->invoice_no) }}" class="btn btn-glass">{{ __('Invoice') }}</a>
                </div>
            </div>
        </div>
    @else
        <div class="cta-band mb-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <h3 class="h4 mb-1">{{ __('Belum ada perjalanan terjadwal') }}</h3>
                <p class="mb-0">{{ __('Temukan destinasi berikutnya dan amankan kursimu sekarang.') }}</p>
            </div>
            <a href="{{ route('packages') }}" class="btn btn-white">{{ __('Jelajahi Paket') }}</a>
        </div>
    @endif

    <div class="card">
        <div class="card-body p-0">
            <div class="d-flex align-items-center justify-content-between p-3 p-md-4 pb-md-3">
                <h2 class="h5 mb-0">{{ __('Booking terbaru') }}</h2>
                <a href="{{ route('user_booking') }}" class="link-arrow small">{{ __('Lihat semua') }} <i class="fas fa-arrow-right"></i></a>
            </div>
            @if ($recent_bookings->isEmpty())
                <div class="px-4 pb-4">
                    @include('front.partials.empty', [
                        'icon' => 'fas fa-suitcase-rolling',
                        'title' => __('Belum ada booking'),
                        'text' => __('Yuk cari paket wisata pertamamu!'),
                        'actionUrl' => route('packages'),
                        'actionLabel' => __('Jelajahi Paket'),
                    ])
                </div>
            @else
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>{{ __('Paket') }}</th>
                                <th>{{ __('Tanggal Tur') }}</th>
                                <th>{{ __('Total') }}</th>
                                <th>{{ __('Status') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($recent_bookings as $b)
                                <tr>
                                    <td>
                                        <a href="{{ route('user_invoice', $b->invoice_no) }}" class="fw-semibold text-ink">{{ $b->package->name ?? __('Paket tidak ditemukan') }}</a>
                                        <div class="xsmall text-muted">{{ $b->invoice_no }}</div>
                                    </td>
                                    <td class="text-nowrap">{{ $fmt($b->tour->tour_start_date ?? null) }}</td>
                                    <td class="text-nowrap fw-semibold">{{ $rp($b->paid_amount) }}</td>
                                    <td><span class="status-pill status-{{ $b->statusTone() }}">{{ __($b->statusLabel()) }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
@endsection

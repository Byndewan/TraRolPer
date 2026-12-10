@extends('admin.layout.master')

@section('title', 'Pemesanan')

@php
    $adm = auth('admin')->user();
    $rp = fn ($v) => 'Rp' . number_format((float) $v, 0, ',', '.');
    $fmt = fn ($d) => $d ? \Carbon\Carbon::parse($d)->translatedFormat('d M Y') : '-';
    $tabs = [
        'all' => 'Semua',
        'action' => 'Perlu Tindakan',
        'pending' => 'Menunggu Bayar',
        'partial' => 'DP / Belum Lunas',
        'paid' => 'Lunas',
        'refund' => 'Pengajuan Refund',
        'closed' => 'Batal / Kedaluwarsa',
    ];
    $sorts = [
        'newest' => 'Terbaru dipesan',
        'oldest' => 'Terlama dipesan',
        'trip_asc' => 'Keberangkatan terdekat',
        'trip_desc' => 'Keberangkatan terjauh',
        'amount_desc' => 'Total terbesar',
    ];
    $query = request()->except('page');
    $tabUrl = fn ($tab) => route('admin_booking_index', array_merge($query, ['status' => $tab]));
    $without = fn (...$keys) => route('admin_booking_index', \Illuminate\Support\Arr::except($query, $keys));

    // Label filter aktif untuk chip yang bisa dihapus
    $chips = [];
    if ($filters['q'] !== '') $chips[] = ['Cari: "' . $filters['q'] . '"', ['q']];
    if ($filters['package_id']) $chips[] = ['Paket: ' . ($packages->firstWhere('id', $filters['package_id'])->name ?? '#' . $filters['package_id']), ['package_id', 'tour_id']];
    if ($filters['tour_id']) {
        $t = $tours->firstWhere('id', $filters['tour_id']);
        $chips[] = ['Keberangkatan: ' . ($t ? $fmt($t->tour_start_date) : '#' . $filters['tour_id']), ['tour_id']];
    }
    if ($filters['method']) $chips[] = ['Metode: ' . \App\Models\Booking::methodLabel($filters['method']), ['method']];
    if ($filters['trip_from'] || $filters['trip_to']) $chips[] = ['Berangkat: ' . ($filters['trip_from'] ? $fmt($filters['trip_from']) : '...') . ' s/d ' . ($filters['trip_to'] ? $fmt($filters['trip_to']) : '...'), ['trip_from', 'trip_to']];
    if ($filters['booked_from'] || $filters['booked_to']) $chips[] = ['Dipesan: ' . ($filters['booked_from'] ? $fmt($filters['booked_from']) : '...') . ' s/d ' . ($filters['booked_to'] ? $fmt($filters['booked_to']) : '...'), ['booked_from', 'booked_to']];
    $dateFilterActive = $filters['trip_from'] || $filters['trip_to'] || $filters['booked_from'] || $filters['booked_to'];
@endphp

@section('main_content')
    @include('admin.layout.nav')
    @include('admin.layout.sidebar')
    <div class="main-content">
        <section class="section">
            <div class="section-header">
                <h1>Pemesanan</h1>
                <div class="ml-auto">
                    @if ($adm?->can('tambah.infoPemesanan'))
                        <a href="{{ route('admin_booking_create') }}" class="btn btn-primary"><i class="fas fa-plus"></i> Booking Manual</a>
                    @endif
                    @if ($adm?->can('manifest.infoPemesanan'))
                        <a href="{{ route('admin_booking_manifest', array_filter(['package_id' => $filters['package_id'], 'tour_id' => $filters['tour_id']])) }}" class="btn btn-outline-secondary"><i class="fas fa-clipboard-list"></i> Manifest</a>
                    @endif
                    @if ($adm?->can('simpanexcel.laporan'))
                        <a href="{{ route('admin_booking_export', $query) }}" class="btn btn-success"><i class="fas fa-file-excel"></i> Export Excel</a>
                    @endif
                    @if ($adm?->can('sampah.infoPemesanan'))
                        <a href="{{ route('admin_booking_trash') }}" class="btn btn-danger"><i class="fas fa-trash"></i> Sampah</a>
                    @endif
                </div>
            </div>

            <div class="section-body">
                {{-- Ringkasan operasional --}}
                <div class="row g-3 mb-4">
                    <div class="col-sm-6 col-xl-3">
                        <a href="{{ route('admin_booking_index', ['status' => 'action']) }}" class="adm-stat {{ $stats['action'] ? 'is-alert' : '' }}">
                            <span class="s-icon tone-accent"><i class="fas fa-bell"></i></span>
                            <div>
                                <div class="s-num">{{ $stats['action'] }}</div>
                                <div class="s-lbl">Perlu tindakan</div>
                                <div class="s-sub">Konfirmasi tunai, refund &amp; DP lewat batas</div>
                            </div>
                        </a>
                    </div>
                    <div class="col-sm-6 col-xl-3">
                        <a href="{{ route('admin_booking_index', ['status' => 'pending']) }}" class="adm-stat">
                            <span class="s-icon tone-warning"><i class="far fa-clock"></i></span>
                            <div>
                                <div class="s-num">{{ $stats['pending'] }}</div>
                                <div class="s-lbl">Menunggu pembayaran</div>
                                <div class="s-sub">Semua metode</div>
                            </div>
                        </a>
                    </div>
                    <div class="col-sm-6 col-xl-3">
                        <a href="{{ route('admin_booking_index', ['status' => 'paid']) }}" class="adm-stat">
                            <span class="s-icon tone-success"><i class="fas fa-check-circle"></i></span>
                            <div class="min-w-0">
                                <div class="s-num">{{ $rp($stats['paid_month_sum']) }}</div>
                                <div class="s-lbl">Lunas bulan ini</div>
                                <div class="s-sub">{{ $stats['paid_month_count'] }} booking</div>
                            </div>
                        </a>
                    </div>
                    <div class="col-sm-6 col-xl-3">
                        <a href="{{ route('admin_booking_index', ['status' => 'paid', 'trip_from' => now()->toDateString(), 'trip_to' => now()->addDays(7)->toDateString(), 'sort' => 'trip_asc']) }}" class="adm-stat">
                            <span class="s-icon tone-info"><i class="fas fa-plane-departure"></i></span>
                            <div>
                                <div class="s-num">{{ $stats['departing_people'] }} <small class="fs-6 fw-semibold text-muted">orang</small></div>
                                <div class="s-lbl">Berangkat 7 hari ke depan</div>
                                <div class="s-sub">{{ $stats['departing_bookings'] }} booking lunas</div>
                            </div>
                        </a>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body">
                        <nav class="adm-tabs" aria-label="Status pemesanan">
                            @foreach ($tabs as $key => $label)
                                <a href="{{ $tabUrl($key) }}" class="{{ $filters['status'] === $key ? 'active' : '' }} {{ $key === 'action' && ($counts['action'] ?? 0) > 0 ? 'is-alert' : '' }}"
                                    @if ($filters['status'] === $key) aria-current="page" @endif>
                                    {{ $label }} <span class="t-count">{{ $counts[$key] ?? 0 }}</span>
                                </a>
                            @endforeach
                        </nav>

                        <form method="GET" action="{{ route('admin_booking_index') }}" class="adm-filter" id="bookingFilter">
                            <input type="hidden" name="status" value="{{ $filters['status'] }}">
                            <div class="row g-2 align-items-end">
                                <div class="col-lg-4">
                                    <label for="f-q" class="form-label">Cari</label>
                                    <div class="adm-search">
                                        <i class="fas fa-search"></i>
                                        <input type="search" id="f-q" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="No. faktur, nama, email, HP, peserta, paket...">
                                    </div>
                                </div>
                                <div class="col-sm-6 col-lg-3">
                                    <label for="f-package" class="form-label">Paket</label>
                                    <select id="f-package" name="package_id" class="form-select" data-reset-tour>
                                        <option value="">Semua paket</option>
                                        @foreach ($packages as $p)
                                            <option value="{{ $p->id }}" @selected($filters['package_id'] === $p->id)>{{ $p->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-sm-6 col-lg-2">
                                    <label for="f-tour" class="form-label">Keberangkatan</label>
                                    <select id="f-tour" name="tour_id" class="form-select" @disabled(!$filters['package_id']) title="{{ $filters['package_id'] ? '' : 'Pilih paket dulu' }}">
                                        <option value="">{{ $filters['package_id'] ? 'Semua jadwal' : 'Pilih paket dulu' }}</option>
                                        @foreach ($tours as $t)
                                            <option value="{{ $t->id }}" @selected($filters['tour_id'] === $t->id)>{{ $fmt($t->tour_start_date) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-sm-6 col-lg-3">
                                    <label for="f-sort" class="form-label">Urutkan</label>
                                    <select id="f-sort" name="sort" class="form-select">
                                        @foreach ($sorts as $key => $label)
                                            <option value="{{ $key }}" @selected($filters['sort'] === $key)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="collapse {{ $dateFilterActive || $filters['method'] ? 'show' : '' }}" id="moreFilters">
                                <div class="row g-2 mt-1">
                                    <div class="col-sm-6 col-lg-2">
                                        <label for="f-method" class="form-label">Metode bayar</label>
                                        <select id="f-method" name="method" class="form-select">
                                            <option value="">Semua metode</option>
                                            @foreach ($methods as $m)
                                                <option value="{{ $m }}" @selected($filters['method'] === $m)>{{ \App\Models\Booking::methodLabel($m) }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-6 col-lg-2">
                                        <label for="f-trip-from" class="form-label">Berangkat dari</label>
                                        <input type="date" id="f-trip-from" name="trip_from" value="{{ $filters['trip_from'] }}" class="form-control">
                                    </div>
                                    <div class="col-6 col-lg-2">
                                        <label for="f-trip-to" class="form-label">Berangkat sampai</label>
                                        <input type="date" id="f-trip-to" name="trip_to" value="{{ $filters['trip_to'] }}" class="form-control">
                                    </div>
                                    <div class="col-6 col-lg-2">
                                        <label for="f-booked-from" class="form-label">Dipesan dari</label>
                                        <input type="date" id="f-booked-from" name="booked_from" value="{{ $filters['booked_from'] }}" class="form-control">
                                    </div>
                                    <div class="col-6 col-lg-2">
                                        <label for="f-booked-to" class="form-label">Dipesan sampai</label>
                                        <input type="date" id="f-booked-to" name="booked_to" value="{{ $filters['booked_to'] }}" class="form-control">
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex flex-wrap gap-2 align-items-center mt-3">
                                <button type="submit" class="btn btn-primary"><i class="fas fa-filter"></i> Terapkan</button>
                                <button type="button" class="btn btn-outline-secondary" data-bs-toggle="collapse" data-bs-target="#moreFilters" aria-expanded="{{ $dateFilterActive || $filters['method'] ? 'true' : 'false' }}" aria-controls="moreFilters">
                                    <i class="far fa-calendar-alt"></i> Tanggal &amp; metode
                                </button>
                                @if ($chips)
                                    <a href="{{ route('admin_booking_index', ['status' => $filters['status']]) }}" class="btn btn-link btn-sm text-danger">Reset filter</a>
                                @endif
                            </div>

                            @if ($chips)
                                <div class="adm-chips mt-3">
                                    @foreach ($chips as [$label, $keys])
                                        <a href="{{ $without(...$keys) }}" class="adm-chip" title="Hapus filter">{{ $label }} <i class="fas fa-times"></i></a>
                                    @endforeach
                                </div>
                            @endif
                        </form>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body p-0">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 px-4 pt-3 pb-2">
                            <span class="small text-muted">
                                Menampilkan <b class="text-dark">{{ $bookings->firstItem() ?? 0 }}&ndash;{{ $bookings->lastItem() ?? 0 }}</b> dari <b class="text-dark">{{ $bookings->total() }}</b> booking
                            </span>
                        </div>

                        @if ($bookings->isEmpty())
                            <div class="adm-empty">
                                <div class="e-icon"><i class="fas fa-inbox"></i></div>
                                <h5 class="mb-1">Tidak ada booking</h5>
                                <p class="mb-0">Belum ada booking yang cocok dengan filter ini.</p>
                            </div>
                        @else
                            <div class="table-responsive">
                                <table class="table adm-booking-table mb-0">
                                    <thead>
                                        <tr>
                                            <th>Faktur</th>
                                            <th>Pemesan</th>
                                            <th>Paket &amp; Keberangkatan</th>
                                            <th class="text-center">Peserta</th>
                                            <th class="text-end">Total</th>
                                            <th>Status</th>
                                            <th class="text-end">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($bookings as $b)
                                            @php
                                                $needsAction = ($b->isPending() && $b->payment_method === 'Cash') || $b->payment_status === \App\Models\Booking::REFUND_REQUESTED;
                                                $waLink = $adm?->can('whatsapp.infoPemesanan') ? \App\Support\BookingWhatsapp::link($b) : null;
                                            @endphp
                                            <tr class="{{ $needsAction ? 'is-action' : '' }}">
                                                <td style="min-width:150px">
                                                    <a href="{{ route('admin_booking_show', $b->id) }}" class="inv">{{ $b->invoice_no }}</a>
                                                    <div class="muted">{{ $b->created_at?->translatedFormat('d M Y, H:i') }}</div>
                                                </td>
                                                <td>
                                                    <div class="adm-person">
                                                        @if ($b->user?->photo && file_exists(public_path('uploads/' . $b->user->photo)))
                                                            <img src="{{ asset('uploads/' . $b->user->photo) }}" alt="" class="adm-avatar">
                                                        @else
                                                            <span class="adm-avatar">{{ mb_strtoupper(mb_substr($b->user->name ?? '?', 0, 1)) }}</span>
                                                        @endif
                                                        <div class="min-w-0">
                                                            <b>{{ $b->user->name ?? 'Pengguna dihapus' }}</b>
                                                            <span>{{ $b->user->email ?? '' }}</span>
                                                            @if ($b->user?->phone)<span>{{ $b->user->phone }}</span>@endif
                                                        </div>
                                                    </div>
                                                </td>
                                                <td style="min-width:200px">
                                                    <div class="fw-semibold text-dark">{{ $b->package->name ?? '-' }}</div>
                                                    <div class="muted"><i class="far fa-calendar me-1"></i>{{ $fmt($b->tour->tour_start_date ?? null) }} &ndash; {{ $fmt($b->tour->tour_end_date ?? null) }}</div>
                                                </td>
                                                <td class="text-center text-nowrap">
                                                    <b>{{ $b->total_person }}</b>
                                                    <div class="muted">{{ $b->adult_count ?: $b->total_person }} dewasa{{ $b->child_count ? ', ' . $b->child_count . ' anak' : '' }}</div>
                                                </td>
                                                <td class="text-end text-nowrap">
                                                    <b class="text-dark">{{ $rp($b->paid_amount) }}</b>
                                                    @if ($b->isPartial())
                                                        <div class="small text-danger">Sisa {{ $rp($b->balance()) }}</div>
                                                    @endif
                                                    @if ($b->discount_amount > 0)
                                                        <div class="muted text-success">{{ $b->voucher->code ?? 'Voucher' }} &minus;{{ $rp($b->discount_amount) }}</div>
                                                    @endif
                                                    <div class="muted">{{ $b->paymentMethodLabel() ?: '-' }}</div>
                                                </td>
                                                <td>
                                                    <span class="adm-status st-{{ $b->statusTone() }}">{{ $b->statusLabel() }}</span>
                                                    @if ($b->isPending() && $b->expires_at)
                                                        <div class="muted mt-1">Batas {{ $b->expires_at->translatedFormat('d M, H:i') }}</div>
                                                    @elseif ($b->payment_status === \App\Models\Booking::REFUND_REQUESTED && $b->cancel_reason)
                                                        <div class="muted mt-1" title="{{ $b->cancel_reason }}">{{ \Illuminate\Support\Str::limit($b->cancel_reason, 40) }}</div>
                                                    @endif
                                                </td>
                                                <td class="text-end text-nowrap">
                                                    <a href="{{ route('admin_booking_show', $b->id) }}" class="btn btn-sm btn-outline-primary">Detail</a>
                                                    <div class="dropdown d-inline-block">
                                                        <button class="btn btn-sm btn-light" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Aksi lain"><i class="fas fa-ellipsis-h"></i></button>
                                                        <ul class="dropdown-menu dropdown-menu-end">
                                                            @if ($b->isPending() && $adm?->can('approve.infoPemesanan'))
                                                                <li>
                                                                    <form action="{{ route('admin_tour_booking_approve', $b->id) }}" method="POST" onsubmit="return confirm(@js($b->isDp() ? 'Konfirmasi DP ' . $rp($b->amountDueNow()) . ' untuk booking ' . $b->invoice_no . '?' : 'Tandai booking ' . $b->invoice_no . ' sebagai LUNAS? E-ticket akan dikirim ke email pelanggan.'))">
                                                                        @csrf
                                                                        <button class="dropdown-item"><i class="fas fa-check"></i> {{ $b->isDp() ? 'Konfirmasi DP' : 'Setujui pembayaran' }}</button>
                                                                    </form>
                                                                </li>
                                                            @endif
                                                            @if ($b->payment_status === \App\Models\Booking::REFUND_REQUESTED && $adm?->can('refund.infoPemesanan'))
                                                                <li><a class="dropdown-item" href="{{ route('admin_booking_show', $b->id) }}#tindakan"><i class="fas fa-undo"></i> Proses refund</a></li>
                                                            @endif
                                                            @if ($adm?->can('infofaktur.infoPemesanan'))
                                                                <li><a class="dropdown-item" href="{{ route('admin_tour_invoice', $b->invoice_no) }}" target="_blank" rel="noopener"><i class="fas fa-file-invoice"></i> Lihat faktur</a></li>
                                                            @endif
                                                            @if ($waLink)
                                                                <li><a class="dropdown-item" href="{{ $waLink }}" target="_blank" rel="noopener"><i class="fab fa-whatsapp"></i> WhatsApp pemesan</a></li>
                                                            @endif
                                                            @if ($adm?->can('hapus.infoPemesanan'))
                                                                <li><hr class="dropdown-divider"></li>
                                                                <li><a class="dropdown-item text-danger" href="{{ route('admin_tour_booking_delete', $b->id) }}" onclick="return confirm(@js('Pindahkan booking ' . $b->invoice_no . ' ke sampah?'))"><i class="fas fa-trash"></i> Hapus</a></li>
                                                            @endif
                                                        </ul>
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            <div class="px-4 py-3">{{ $bookings->links() }}</div>
                        @endif
                    </div>
                </div>
            </div>
        </section>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            var form = document.getElementById('bookingFilter');
            if (!form) return;
            // Ganti paket: kosongkan jadwal lalu muat ulang agar daftar jadwal mengikuti paket
            var pkg = form.querySelector('[data-reset-tour]');
            var tour = form.querySelector('#f-tour');
            pkg.addEventListener('change', function () { if (tour) tour.value = ''; form.submit(); });
            form.querySelector('#f-sort').addEventListener('change', function () { form.submit(); });
            if (tour) tour.addEventListener('change', function () { form.submit(); });
            // Jangan kirim parameter kosong supaya URL tetap bersih
            form.addEventListener('submit', function () {
                form.querySelectorAll('input, select').forEach(function (el) { if (!el.value) el.disabled = true; });
            });
        })();
    </script>
@endpush

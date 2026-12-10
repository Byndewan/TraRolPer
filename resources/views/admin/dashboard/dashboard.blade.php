@extends('admin.layout.master')

@section('main_content')
    @include('admin.layout.nav')
    @include('admin.layout.sidebar')
    <div class="main-content">
        <section class="section">
            <div class="section-header">
                <h1>Dashboard</h1>
            </div>
            <div class="row mb-5">
                <div class="col-lg-4 col-md-6 col-sm-6 col-12">
                    <div class="card card-statistic-1">
                        <div class="card-icon bg-primary">
                            <i class="fas fa-layer-group"></i>
                        </div>
                        <div class="card-wrap">
                            <div class="card-header">
                                <h4>Jumlah Slider</h4>
                            </div>
                            <div class="card-body">
                                {{ $total_sliders }}
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4 col-md-6 col-sm-6 col-12">
                    <div class="card card-statistic-1">
                        <div class="card-icon bg-danger">
                            <i class="fas fa-pen"></i>
                        </div>
                        <div class="card-wrap">
                            <div class="card-header">
                                <h4>Jumlah Testimoni</h4>
                            </div>
                            <div class="card-body">
                                {{ $total_testimonials }}
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4 col-md-6 col-sm-6 col-12">
                    <div class="card card-statistic-1">
                        <div class="card-icon bg-warning">
                            <i class="fas fa-users-cog"></i>
                        </div>
                        <div class="card-wrap">
                            <div class="card-header">
                                <h4>Jumlah Anggota Tim</h4>
                            </div>
                            <div class="card-body">
                                {{ $total_team_members }}
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4 col-md-6 col-sm-6 col-12">
                    <div class="card card-statistic-1">
                        <div class="card-icon bg-success">
                            <i class="fab fa-blogger-b"></i>
                        </div>
                        <div class="card-wrap">
                            <div class="card-header">
                                <h4>Jumlah Postingan</h4>
                            </div>
                            <div class="card-body">
                                {{ $total_posts }}
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4 col-md-6 col-sm-6 col-12">
                    <div class="card card-statistic-1">
                        <div class="card-icon bg-primary">
                            <i class="fas fa-plane"></i>
                        </div>
                        <div class="card-wrap">
                            <div class="card-header">
                                <h4>Jumlah Destinasi</h4>
                            </div>
                            <div class="card-body">
                                {{ $total_destinations }}
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4 col-md-6 col-sm-6 col-12">
                    <div class="card card-statistic-1">
                        <div class="card-icon bg-success">
                            <i class="fas fa-box"></i>
                        </div>
                        <div class="card-wrap">
                            <div class="card-header">
                                <h4>Total Paket</h4>
                            </div>
                            <div class="card-body">
                                {{ $total_packages }}
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4 col-md-6 col-sm-6 col-12">
                    <div class="card card-statistic-1">
                        <div class="card-icon bg-primary">
                            <i class="far fa-user"></i>
                        </div>
                        <div class="card-wrap">
                            <div class="card-header">
                                <h4>Jumlah Pengguna</h4>
                            </div>
                            <div class="card-body">
                                {{ $total_users }}
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4 col-md-6 col-sm-6 col-12">
                    <div class="card card-statistic-1">
                        <div class="card-icon bg-danger">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="card-wrap">
                            <div class="card-header">
                                <h4>Jumlah Pengikut</h4>
                            </div>
                            <div class="card-body">
                                {{ $total_subscribers }}
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4 col-md-6 col-sm-6 col-12">
                    <div class="card card-statistic-1">
                        <div class="card-icon bg-warning">
                            <i class="fas fa-shipping-fast"></i>
                        </div>
                        <div class="card-wrap">
                            <div class="card-header">
                                <h4>Total Tur</h4>
                            </div>
                            <div class="card-body">
                                {{ $total_tours }}
                            </div>
                        </div>
                    </div>
                </div>

            </div>

            <form method="GET" action="{{ route('admin_dashboard') }}" class="mb-3">
                <select name="year" onchange="this.form.submit()" class="form-control w-auto d-inline-block">
                    @for ($y = now()->year; $y >= 2020; $y--)
                        <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endfor
                </select>
            </form>

            @php
                $rp = fn ($v) => 'Rp' . number_format((float) $v, 0, ',', '.');
                $maxRevenue = max(1, (float) ($topPackages->max('revenue') ?? 0));
            @endphp
            <style>
                .viz-root { --surface-1:#ffffff; --track:#efefef; --text-primary:#191919; --text-secondary:#666666; --series-1:#257de0; }
                .viz-root .kpi { background:var(--surface-1); border-radius:8px; padding:16px 18px; height:100%; }
                .viz-root .kpi .label { color:var(--text-secondary); font-size:13px; }
                .viz-root .kpi .value { color:var(--text-primary); font-size:28px; font-weight:700; line-height:1.2; }
                .viz-root .kpi .sub { color:var(--text-secondary); font-size:12px; }
                .viz-root .bar-track { background:var(--track); border-radius:4px; height:10px; width:100%; }
                .viz-root .bar-fill { background:var(--series-1); border-radius:4px; height:10px; min-width:4px; }
                .viz-root td { vertical-align:middle; }
            </style>

            <div class="viz-root mb-4">
                <div class="row">
                    <div class="col-lg-3 col-md-6 mb-3">
                        <div class="kpi card mb-0">
                            <div class="label">Booking dibayar ({{ $year }})</div>
                            <div class="value">{{ $kpi['pay_rate'] !== null ? $kpi['pay_rate'] . '%' : '—' }}</div>
                            <div class="sub">{{ $kpi['paid'] }} lunas dari booking yang sudah selesai diproses</div>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6 mb-3">
                        <div class="kpi card mb-0">
                            <div class="label">Tingkat pembatalan ({{ $year }})</div>
                            <div class="value">{{ $kpi['cancel_rate'] !== null ? $kpi['cancel_rate'] . '%' : '—' }}</div>
                            <div class="sub">{{ $kpi['cancelled'] }} dari {{ $kpi['total_bookings'] }} booking (batal, kedaluwarsa, refund)</div>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6 mb-3">
                        <div class="kpi card mb-0">
                            <div class="label">Pendapatan bulan ini</div>
                            <div class="value">{{ $rp($kpi['month_income']) }}</div>
                            <div class="sub">{{ now()->translatedFormat('F Y') }}, booking lunas</div>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6 mb-3">
                        <div class="kpi card mb-0">
                            <div class="label">Perlu tindakan</div>
                            <div class="value">{{ $kpi['pending'] + $kpi['refund_requests'] }}</div>
                            <div class="sub">{{ $kpi['pending'] }} menunggu bayar · {{ $kpi['refund_requests'] }} pengajuan refund</div>
                        </div>
                    </div>
                </div>
            </div>

            <canvas id="incomeChart" class="mb-5" height="100" role="img" aria-label="Grafik pemasukan bulanan tahun {{ $year }}"></canvas>

            <div class="row viz-root">
                <div class="col-lg-6 mb-4">
                    <div class="card h-100">
                        <div class="card-header"><h4>Paket terlaris {{ $year }} (pendapatan)</h4></div>
                        <div class="card-body">
                            @if ($topPackages->isEmpty())
                                <p class="text-muted mb-0">Belum ada booking lunas di tahun ini.</p>
                            @else
                                <table class="table table-sm mb-0">
                                    <thead>
                                        <tr><th>Paket</th><th style="width:35%">Pendapatan</th><th class="text-end">Booking</th><th class="text-end" title="Booking lunas ÷ kunjungan halaman paket">Konversi</th></tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($topPackages as $p)
                                            <tr>
                                                <td>{{ $p->name }}</td>
                                                <td>
                                                    <div class="small">{{ $rp($p->revenue) }}</div>
                                                    <div class="bar-track" title="{{ $p->name }}: {{ $rp($p->revenue) }}">
                                                        <div class="bar-fill" style="width: {{ round($p->revenue / $maxRevenue * 100, 1) }}%"></div>
                                                    </div>
                                                </td>
                                                <td class="text-end">{{ $p->paid_bookings }}<div class="small text-muted">{{ $p->travellers }} org</div></td>
                                                <td class="text-end">
                                                    {{ $p->view_count > 0 ? round($p->paid_bookings / $p->view_count * 100, 1) . '%' : '—' }}
                                                    <div class="small text-muted">{{ number_format($p->view_count, 0, ',', '.') }} kunjungan</div>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                                <p class="small text-muted mt-2 mb-0">Kunjungan dihitung sekali per sesi, sejak fitur pelacakan aktif.</p>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="col-lg-6 mb-4">
                    <div class="card h-100">
                        <div class="card-header"><h4>Okupansi tur mendatang</h4></div>
                        <div class="card-body">
                            @if ($upcomingTours->isEmpty())
                                <p class="text-muted mb-0">Tidak ada tur yang akan datang.</p>
                            @else
                                <table class="table table-sm mb-0">
                                    <thead>
                                        <tr><th>Tur</th><th style="width:40%">Terisi</th><th class="text-end">Kursi</th></tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($upcomingTours as $t)
                                            <tr>
                                                <td>
                                                    {{ $t->package->name ?? '-' }}
                                                    <div class="small text-muted">{{ \Carbon\Carbon::parse($t->tour_start_date)->translatedFormat('d M Y') }}</div>
                                                </td>
                                                <td>
                                                    @if ($t->occupancy === null)
                                                        <span class="small text-muted">Kursi tidak terbatas</span>
                                                    @else
                                                        <div class="small">
                                                            {{ $t->occupancy }}%
                                                            @if ($t->occupancy >= 100)
                                                                · <i class="fas fa-check-circle"></i> Penuh
                                                            @elseif ($t->occupancy >= 80)
                                                                · <i class="fas fa-exclamation-circle"></i> Hampir penuh
                                                            @endif
                                                        </div>
                                                        <div class="bar-track" title="{{ $t->booked }} dari {{ $t->total_seat }} kursi terisi">
                                                            <div class="bar-fill" style="width: {{ $t->occupancy }}%"></div>
                                                        </div>
                                                    @endif
                                                </td>
                                                <td class="text-end">{{ $t->booked }} / {{ $t->occupancy === null ? '∞' : $t->total_seat }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            @endif
                        </div>
                    </div>
                </div>
            </div>


        </section>
    </div>


<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
    const ctx = document.getElementById('incomeChart').getContext('2d');
    const incomeChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: [
                'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
                'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'
            ],
            datasets: [{
                label: 'Total Pemasukan',
                data: [
                    @for ($i = 1; $i <= 12; $i++)
                        {{ $monthlyIncome[$i] ?? 0 }},
                    @endfor
                ],
                backgroundColor: '#257de0',
                borderRadius: 4,
                maxBarThickness: 32
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { display: false },
                tooltip: { callbacks: { label: (c) => 'Rp' + c.parsed.y.toLocaleString('id-ID') } },
                title: {
                    display: true,
                    text: 'Pemasukan Bulanan Tahun {{ $year }}'
                }
            },
            scales: {
                x: { grid: { display: false } },
                y: {
                    beginAtZero: true,
                    suggestedMax: 1000000, // tahun tanpa data: sumbu tetap Rp0 – Rp1 jt, bukan Rp0,1 dst.
                    grid: { color: '#efefef' },
                    ticks: {
                        precision: 0,
                        callback: function(value) {
                            return 'Rp' + value.toLocaleString('id-ID');
                        }
                    }
                }
            }
        }
    });
</script>


@endsection

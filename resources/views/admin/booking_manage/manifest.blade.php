@extends('admin.layout.master')

@section('title', 'Manifest Keberangkatan')

@php
    $fmt = fn ($d) => $d ? \Carbon\Carbon::parse($d)->translatedFormat('d M Y') : '-';
    $rp = fn ($v) => 'Rp' . number_format((float) $v, 0, ',', '.');
    $params = array_filter(['tour_id' => $tour?->id, 'include_pending' => $includePending ? 1 : null]);
    $people = $bookings->sum(fn ($b) => max($b->participants->count(), (int) $b->total_person));
    $unpaid = $bookings->filter(fn ($b) => $b->balance() > 0);
@endphp

@section('main_content')
    @include('admin.layout.nav')
    @include('admin.layout.sidebar')
    <div class="main-content">
        <section class="section">
            <div class="section-header">
                <a href="{{ route('admin_booking_index') }}" class="btn btn-light btn-sm" aria-label="Kembali"><i class="fas fa-arrow-left"></i></a>
                <h1>Manifest Keberangkatan</h1>
                @if ($tour)
                    <div class="ml-auto">
                        <a href="{{ route('admin_booking_manifest_pdf', $params) }}" class="btn btn-danger"><i class="fas fa-file-pdf"></i> PDF</a>
                        <a href="{{ route('admin_booking_manifest_excel', $params) }}" class="btn btn-success"><i class="fas fa-file-excel"></i> Excel</a>
                    </div>
                @endif
            </div>

            <div class="section-body">
                <div class="card">
                    <div class="card-body">
                        <form method="GET" action="{{ route('admin_booking_manifest') }}" id="manifestFilter" class="row g-2 align-items-end">
                            <div class="col-md-5">
                                <label class="form-label" for="m-package">Paket</label>
                                <select class="form-select" id="m-package" name="package_id" data-reset-tour>
                                    <option value="">Pilih paket</option>
                                    @foreach ($packages as $p)
                                        <option value="{{ $p->id }}" @selected(($tour?->package_id ?? (int) request('package_id')) === $p->id)>{{ $p->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="m-tour">Keberangkatan</label>
                                <select class="form-select" id="m-tour" name="tour_id" @disabled($tours->isEmpty())>
                                    <option value="">{{ $tours->isEmpty() ? 'Pilih paket dulu' : 'Pilih tanggal' }}</option>
                                    @foreach ($tours as $t)
                                        <option value="{{ $t->id }}" @selected($tour?->id === $t->id)>{{ $fmt($t->tour_start_date) }} – {{ $fmt($t->tour_end_date) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" id="m-pending" name="include_pending" value="1" @checked($includePending)>
                                    <label class="form-check-label" for="m-pending">Sertakan yang belum bayar</label>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                @if (!$tour)
                    <div class="card">
                        <div class="card-body adm-empty">
                            <span class="e-icon"><i class="fas fa-clipboard-list"></i></span>
                            <h5>Pilih paket dan tanggal keberangkatan</h5>
                            <p class="text-muted mb-0">Manifest berisi semua peserta dari booking yang sudah DP atau lunas, siap dicetak untuk pemandu dan petugas.</p>
                        </div>
                    </div>
                @else
                    <div class="row g-3 mb-3">
                        <div class="col-sm-4"><div class="adm-stat"><span class="s-icon tone-primary"><i class="fas fa-users"></i></span><div><div class="s-num">{{ $people }}</div><div class="s-lbl">Peserta</div></div></div></div>
                        <div class="col-sm-4"><div class="adm-stat"><span class="s-icon tone-info"><i class="fas fa-receipt"></i></span><div><div class="s-num">{{ $bookings->count() }}</div><div class="s-lbl">Booking</div></div></div></div>
                        <div class="col-sm-4"><div class="adm-stat {{ $unpaid->count() ? 'is-alert' : '' }}"><span class="s-icon tone-warning"><i class="fas fa-hand-holding-usd"></i></span><div><div class="s-num">{{ $unpaid->count() }}</div><div class="s-lbl">Belum lunas</div><div class="s-sub">{{ $rp($unpaid->sum(fn ($b) => $b->balance())) }}</div></div></div></div>
                    </div>

                    <div class="card">
                        <div class="card-header"><h4>{{ $tour->package->name ?? '-' }} &middot; {{ $fmt($tour->tour_start_date) }} – {{ $fmt($tour->tour_end_date) }}</h4></div>
                        <div class="card-body p-0">
                            @if ($bookings->isEmpty())
                                <p class="text-muted p-4 mb-0">Belum ada peserta yang terkonfirmasi untuk keberangkatan ini.</p>
                            @else
                                <div class="table-responsive">
                                    <table class="table mb-0">
                                        <thead><tr><th>#</th><th>Peserta</th><th>NIK / Paspor</th><th>Invoice</th><th>Pemesan</th><th>Status</th></tr></thead>
                                        <tbody>
                                            @php $no = 1; @endphp
                                            @foreach ($bookings as $b)
                                                @php $list = $b->participants->count() ? $b->participants : collect([(object) ['name' => $b->user->name ?? '-', 'id_number' => null, 'type' => 'adult']]); @endphp
                                                @foreach ($list as $p)
                                                    <tr>
                                                        <td>{{ $no++ }}</td>
                                                        <td class="fw-semibold text-dark">{{ $p->name }} <span class="badge {{ $p->type === 'child' ? 'bg-info' : 'bg-secondary' }} ms-1">{{ $p->type === 'child' ? 'Anak' : 'Dewasa' }}</span></td>
                                                        <td>{{ $p->id_number ?: '-' }}</td>
                                                        @if ($loop->first)
                                                            <td rowspan="{{ $list->count() }}"><a href="{{ route('admin_booking_show', $b->id) }}" class="font-monospace small">{{ $b->invoice_no }}</a></td>
                                                            <td rowspan="{{ $list->count() }}">{{ $b->user->name ?? '-' }}<div class="small text-muted">{{ $b->user->phone ?? '' }}</div></td>
                                                            <td rowspan="{{ $list->count() }}">
                                                                <span class="adm-status st-{{ $b->statusTone() }}">{{ $b->statusLabel() }}</span>
                                                                @if ($b->balance() > 0)<div class="small text-danger mt-1">Sisa {{ $rp($b->balance()) }}</div>@endif
                                                            </td>
                                                        @endif
                                                    </tr>
                                                @endforeach
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif
                        </div>
                    </div>
                @endif
            </div>
        </section>
    </div>

    <script>
        (function () {
            const form = document.getElementById('manifestFilter');
            form.querySelectorAll('select, input[type=checkbox]').forEach(el => el.addEventListener('change', () => {
                if (el.hasAttribute('data-reset-tour')) form.querySelector('[name=tour_id]').value = '';
                form.querySelectorAll('select').forEach(s => { if (!s.value) s.disabled = true; });
                form.submit();
            }));
        })();
    </script>
@endsection

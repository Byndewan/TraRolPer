@extends('user.layout.panel')

@section('title', __('Invoice') . ' ' . $invoice_no)

@section('panel_content')
    @php
        $u = Auth::guard('web')->user();
        $rp = fn ($v) => 'Rp' . number_format((float) $v, 0, ',', '.');
        $fmt = fn ($d) => $d ? \Carbon\Carbon::parse($d)->translatedFormat('d M Y') : '-';
        $pkg = $booking->package;
        $adults = $booking->adult_count ?: $booking->total_person;
        $children = (int) $booking->child_count;
        $adultPrice = (float) ($pkg->price ?? 0);
        $childPrice = $pkg ? (float) $pkg->childPrice() : 0;
        $subtotal = $booking->subtotal ?? $booking->paid_amount;
        $addr = collect([$u->city, $u->state, $u->country, $u->zip])->filter()->implode(', ');
    @endphp

    <div class="panel-title d-print-none">
        <div>
            <a href="{{ route('user_booking') }}" class="link-arrow small mb-2"><i class="fas fa-arrow-left"></i> {{ __('Kembali ke Pemesanan') }}</a>
            <h1>{{ __('Invoice') }}</h1>
        </div>
        <div class="d-flex gap-2">
            @if ($booking->isPaid())
                <a href="{{ route('user_booking_eticket', $booking->id) }}" class="btn btn-soft"><i class="fas fa-ticket-alt me-1"></i>{{ __('E-Ticket') }}</a>
            @endif
            <button type="button" class="btn btn-primary" onclick="window.print()"><i class="fas fa-print me-1"></i>{{ __('Cetak Faktur') }}</button>
        </div>
    </div>

    <div class="invoice-sheet">
        <div class="inv-head">
            <div>
                @include('front.partials.brand')
                <div class="small text-muted mt-2">
                    {{ $setting->footer_address ?? '' }}
                </div>
            </div>
            <div class="text-sm-end">
                <div class="inv-label">{{ __('Faktur') }}</div>
                <div class="h4 fw-bold mb-1">{{ $invoice_no }}</div>
                <div class="small text-muted">{{ __('Tanggal Pemesanan') }}: {{ $booking->created_at->translatedFormat('d M Y') }}</div>
                <span class="status-pill status-{{ $booking->statusTone() }} mt-2">{{ __($booking->statusLabel()) }}</span>
            </div>
        </div>

        <div class="row g-4 py-4">
            <div class="col-sm-6">
                <div class="inv-label">{{ __('Faktur Untuk') }}</div>
                <div class="fw-bold text-ink">{{ $u->name }}</div>
                <div class="small text-muted">{{ $u->email }}</div>
                @if ($u->phone)<div class="small text-muted">{{ $u->phone }}</div>@endif
                @if ($u->address)<div class="small text-muted">{{ $u->address }}</div>@endif
                @if ($addr)<div class="small text-muted">{{ $addr }}</div>@endif
            </div>
            <div class="col-sm-6 text-sm-end">
                <div class="inv-label">{{ __('Faktur Dari') }}</div>
                <div class="fw-bold text-ink">{{ config('app.name') }}</div>
                @if ($admin_data)
                    <div class="small text-muted">{{ $admin_data->email }}</div>
                @endif
                <div class="small text-muted">{{ __('Metode Pembayaran') }}: {{ $booking->paymentMethodLabel() ?: '-' }}</div>
                @if ($booking->paid_at)
                    <div class="small text-muted">{{ __('Dibayar') }}: {{ $booking->paid_at->translatedFormat('d M Y H:i') }}</div>
                @endif
            </div>
        </div>

        <div class="p-3 rounded-3 mb-4" style="background:var(--ts-primary-50)">
            <div class="d-flex flex-wrap gap-3 justify-content-between align-items-center">
                <div>
                    <div class="inv-label">{{ __('Paket') }}</div>
                    <div class="fw-bold text-ink">{{ $pkg->name ?? __('Paket tidak ditemukan') }}</div>
                </div>
                <div>
                    <div class="inv-label">{{ __('Tanggal Tur') }}</div>
                    <div class="fw-semibold text-ink">{{ $fmt($booking->tour->tour_start_date ?? null) }} &ndash; {{ $fmt($booking->tour->tour_end_date ?? null) }}</div>
                </div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>{{ __('Deskripsi') }}</th>
                        <th class="text-end">{{ __('Harga') }}</th>
                        <th class="text-center">{{ __('Jumlah') }}</th>
                        <th class="text-end">{{ __('Total') }}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>{{ __('Dewasa') }}</td>
                        <td class="text-end">{{ $rp($adultPrice) }}</td>
                        <td class="text-center">{{ $adults }}</td>
                        <td class="text-end">{{ $rp($adultPrice * $adults) }}</td>
                    </tr>
                    @if ($children > 0)
                        <tr>
                            <td>{{ __('Anak') }}</td>
                            <td class="text-end">{{ $rp($childPrice) }}</td>
                            <td class="text-center">{{ $children }}</td>
                            <td class="text-end">{{ $rp($childPrice * $children) }}</td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>

        <div class="row justify-content-end mt-3">
            <div class="col-sm-7 col-md-5">
                <div class="inv-total">
                    <div class="d-flex justify-content-between small mb-1"><span class="text-muted">{{ __('Subtotal') }}</span><span>{{ $rp($subtotal) }}</span></div>
                    @if ($booking->discount_amount > 0)
                        <div class="d-flex justify-content-between small mb-1 text-success">
                            <span>{{ __('Diskon') }}@if ($booking->voucher) ({{ $booking->voucher->code }})@endif</span>
                            <span>&minus;{{ $rp($booking->discount_amount) }}</span>
                        </div>
                    @endif
                    <div class="d-flex justify-content-between fw-bold text-ink fs-5 pt-2 mt-2 border-top"><span>{{ __('Total') }}</span><span>{{ $rp($booking->paid_amount) }}</span></div>
                    @if ($booking->amountPaid() > 0 && $booking->balance() > 0)
                        <div class="d-flex justify-content-between small mt-2"><span class="text-muted">{{ __('Sudah dibayar') }}</span><span>{{ $rp($booking->amountPaid()) }}</span></div>
                        <div class="d-flex justify-content-between small fw-semibold text-danger"><span>{{ __('Sisa tagihan') }}</span><span>{{ $rp($booking->balance()) }}</span></div>
                    @endif
                </div>
            </div>
        </div>

        @if ($booking->participants->count())
            <div class="mt-4">
                <div class="inv-label mb-2">{{ __('Peserta') }}</div>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead><tr><th>#</th><th>{{ __('Nama') }}</th><th>{{ __('NIK / Paspor') }}</th><th>{{ __('Kategori') }}</th></tr></thead>
                        <tbody>
                            @foreach ($booking->participants as $p)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>{{ $p->name }}</td>
                                    <td>{{ $p->id_number ?: '-' }}</td>
                                    <td>{{ $p->type === 'child' ? __('Anak') : __('Dewasa') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        <p class="xsmall text-muted text-center mt-4 mb-0">{{ __('Terima kasih telah memesan bersama :app.', ['app' => config('app.name')]) }}</p>
    </div>
@endsection

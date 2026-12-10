@php
    $b = $booking;
    $rp = fn ($v) => 'Rp' . number_format((float) $v, 0, ',', '.');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>E-Ticket {{ $b->invoice_no }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #3b4757; }
        .header { background: #0f766e; color: #fff; padding: 18px 22px; border-radius: 10px; }
        .header h1 { margin: 0; font-size: 22px; }
        .header small { font-size: 11px; }
        .box { border: 1px solid #c0d5ff; padding: 14px 20px; margin-top: 14px; }
        table { width: 100%; border-collapse: collapse; }
        td, th { padding: 6px 4px; text-align: left; vertical-align: top; }
        th { background: #ecf7f5; color: #094c47; }
        .label { color: #6b7685; width: 35%; }
        .status { color: #15803d; font-weight: bold; }
        .footer { margin-top: 20px; font-size: 10px; color: #9aa3ae; }
    </style>
</head>
<body>
    <div class="header">
        <h1>E-TICKET TripSummit</h1>
        <small>No. Invoice: {{ $b->invoice_no }}</small>
    </div>

    <div class="box">
        <table>
            <tr><td class="label">Paket</td><td><b>{{ $b->package->name }}</b></td></tr>
            <tr><td class="label">Tanggal Berangkat</td><td>{{ \Carbon\Carbon::parse($b->tour->tour_start_date)->translatedFormat('l, d F Y') }}</td></tr>
            <tr><td class="label">Tanggal Selesai</td><td>{{ \Carbon\Carbon::parse($b->tour->tour_end_date)->translatedFormat('l, d F Y') }}</td></tr>
            <tr><td class="label">Pemesan</td><td>{{ $b->user->name }} ({{ $b->user->email }})</td></tr>
            <tr><td class="label">Jumlah Peserta</td><td>{{ $b->adult_count }} dewasa{{ $b->child_count ? ', ' . $b->child_count . ' anak' : '' }}</td></tr>
            <tr><td class="label">Metode Pembayaran</td><td>{{ $b->paymentMethodLabel() }}</td></tr>
            <tr><td class="label">Total Dibayar</td><td>{{ $rp($b->paid_amount) }}</td></tr>
            <tr><td class="label">Status</td><td class="status">{{ $b->statusLabel() }}</td></tr>
        </table>
    </div>

    @if ($b->participants->count())
        <div class="box">
            <b>Daftar Peserta</b>
            <table style="margin-top:6px;">
                <tr><th>#</th><th>Nama</th><th>NIK / Paspor</th><th>Kategori</th></tr>
                @foreach ($b->participants as $i => $p)
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td>{{ $p->name }}</td>
                        <td>{{ $p->id_number ?: '-' }}</td>
                        <td>{{ $p->type === 'child' ? 'Anak' : 'Dewasa' }}</td>
                    </tr>
                @endforeach
            </table>
        </div>
    @endif

    <div class="footer">
        Tunjukkan e-ticket ini beserta kartu identitas saat keberangkatan. Dicetak {{ now()->translatedFormat('d F Y H:i') }}.
    </div>
</body>
</html>

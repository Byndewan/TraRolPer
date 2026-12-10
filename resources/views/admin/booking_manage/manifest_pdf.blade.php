@php
    $fmt = fn ($d) => $d ? \Carbon\Carbon::parse($d)->translatedFormat('d M Y') : '-';
    $rp = fn ($v) => 'Rp' . number_format((float) $v, 0, ',', '.');
    $no = 1;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Manifest {{ $tour->package->name ?? '' }} {{ $tour->tour_start_date }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10.5px; color: #3b4757; }
        .header { background: #0f766e; color: #fff; padding: 12px 16px; border-radius: 8px; }
        .header h1 { margin: 0 0 2px; font-size: 17px; }
        .meta { margin: 10px 0 12px; }
        .meta span { margin-right: 18px; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #ecf7f5; color: #094c47; text-align: left; padding: 6px; font-size: 10px; }
        td { padding: 6px; border-bottom: 1px solid #e6e4dc; vertical-align: top; }
        .muted { color: #6b7685; }
        .due { color: #c8384b; font-weight: bold; }
        .sign td { border: 0; padding-top: 40px; width: 33%; text-align: center; }
    </style>
</head>
<body>
    <div class="header">
        <h1>MANIFEST PESERTA</h1>
        {{ $tour->package->name ?? '-' }} &middot; {{ $fmt($tour->tour_start_date) }} – {{ $fmt($tour->tour_end_date) }}
    </div>
    <div class="meta">
        <span>Booking: <b>{{ $bookings->count() }}</b></span>
        <span>Peserta: <b>{{ $bookings->sum(fn ($b) => max($b->participants->count(), (int) $b->total_person)) }}</b></span>
        <span>Kapasitas: <b>{{ $tour->isUnlimited() ? 'tidak terbatas' : $tour->total_seat }}</b></span>
        <span class="muted">Dicetak {{ now()->translatedFormat('d M Y H:i') }}{{ $includePending ? ' · termasuk booking belum bayar' : '' }}</span>
    </div>

    <table>
        <thead>
            <tr><th style="width:28px">No</th><th>Nama Peserta</th><th>Kategori</th><th>NIK / Paspor</th><th>Invoice</th><th>Pemesan / Telepon</th><th>Status</th><th style="width:60px">Hadir</th></tr>
        </thead>
        <tbody>
            @forelse ($bookings as $b)
                @php $list = $b->participants->count() ? $b->participants : collect([(object) ['name' => $b->user->name ?? '-', 'id_number' => null, 'type' => 'adult']]); @endphp
                @foreach ($list as $p)
                    <tr>
                        <td>{{ $no++ }}</td>
                        <td><b>{{ $p->name }}</b></td>
                        <td>{{ $p->type === 'child' ? 'Anak' : 'Dewasa' }}</td>
                        <td>{{ $p->id_number ?: '-' }}</td>
                        <td>{{ $b->invoice_no }}</td>
                        <td>{{ $b->user->name ?? '-' }}<br><span class="muted">{{ $b->user->phone ?? '' }}</span></td>
                        <td>{{ $b->statusLabel() }}@if ($b->balance() > 0)<br><span class="due">Sisa {{ $rp($b->balance()) }}</span>@endif</td>
                        <td></td>
                    </tr>
                @endforeach
            @empty
                <tr><td colspan="8" class="muted">Belum ada peserta terkonfirmasi.</td></tr>
            @endforelse
        </tbody>
    </table>

    <table class="sign">
        <tr><td>Petugas,<br><br><br>(..................................)</td><td></td><td>Pemandu,<br><br><br>(..................................)</td></tr>
    </table>
</body>
</html>

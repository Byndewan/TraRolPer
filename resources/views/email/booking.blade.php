@extends('email.layout')

@php
    $b = $booking;
    $rp = fn ($v) => 'Rp' . number_format((float) $v, 0, ',', '.');
    $start = \Carbon\Carbon::parse($b->tour->tour_start_date)->translatedFormat('d F Y');
    $end = \Carbon\Carbon::parse($b->tour->tour_end_date)->translatedFormat('d F Y');
    $heads = [
        'created' => ['Booking diterima', '#b45309', '#fdf4e3'],
        'paid' => ['Pembayaran berhasil', '#15803d', '#e9f7ee'],
        'cancelled' => ['Booking dibatalkan', '#c8384b', '#fdecef'],
        'expired' => ['Booking kedaluwarsa', '#6b7685', '#f1f1ec'],
        'refund_requested' => ['Pengajuan refund diterima', '#2563eb', '#eaf1fe'],
        'refunded' => ['Refund selesai', '#15803d', '#e9f7ee'],
        'refund_rejected' => ['Refund tidak disetujui', '#c8384b', '#fdecef'],
        'reminder' => ['Perjalanan sebentar lagi', '#0f766e', '#ecf7f5'],
        'dp_paid' => ['DP berhasil diterima', '#0f766e', '#ecf7f5'],
        'balance_reminder' => ['Saatnya pelunasan', '#b45309', '#fdf4e3'],
        'rescheduled' => ['Jadwal tur diperbarui', '#2563eb', '#eaf1fe'],
    ];
    [$headline, $tone, $toneBg] = $heads[$type] ?? ['Info booking', '#0f766e', '#ecf7f5'];
    $rows = [
        ['Invoice', $b->invoice_no],
        ['Paket', $b->package->name],
        ['Tanggal Tur', $start . ' – ' . $end],
        ['Peserta', ($b->adult_count ?: $b->total_person) . ' dewasa' . ($b->child_count ? ', ' . $b->child_count . ' anak' : '')],
        ['Pembayaran', ($b->paymentMethodLabel() ?: '-') . ($b->isDp() ? ' (DP)' : '')],
    ];
    if ($b->isDp() || $b->amountPaid() > 0 && $b->balance() > 0) {
        $rows[] = ['Sudah dibayar', $rp($b->amountPaid())];
        $rows[] = ['Sisa tagihan', $rp($b->balance())];
        if ($b->balance_due_at && $b->balance() > 0) {
            $rows[] = ['Batas pelunasan', $b->balance_due_at->translatedFormat('d F Y')];
        }
    }
@endphp

@section('subject', $headline)
@section('preheader', $headline . ' – ' . $b->package->name)

@section('content')
    <span style="display:inline-block; background:{{ $toneBg }}; color:{{ $tone }}; font-size:12px; font-weight:700; padding:5px 12px; border-radius:999px;">{{ $b->statusLabel() }}</span>
    <h1 style="margin:14px 0 6px; font-size:22px; line-height:1.3; color:#0f1b2a;">{{ $headline }}</h1>
    <p style="margin:0 0 16px;">Halo {{ $b->user->name }},</p>

    @switch($type)
        @case('created')
            <p style="margin:0 0 12px;">Booking Anda untuk <b style="color:#0f1b2a;">{{ $b->package->name }}</b> sudah kami terima dengan status <b>menunggu pembayaran</b>.</p>
            @if ($b->expires_at)
                <p style="margin:0 0 12px; background:#fdf4e3; border-radius:12px; padding:12px 14px; color:#78350f;">Selesaikan pembayaran sebelum <b>{{ $b->expires_at->translatedFormat('d F Y H:i') }}</b>. Setelah itu booking otomatis kedaluwarsa dan kursi dilepas.</p>
            @endif
            @if ($b->isDp())
                <p style="margin:0 0 12px;">Anda memilih bayar DP. Bayar <b>{{ $rp($b->dp_amount) }}</b> sekarang untuk mengamankan kursi; sisanya dilunasi sebelum keberangkatan.</p>
            @endif
            @if ($b->payment_method === 'Cash')
                <p style="margin:0 0 12px;">Silakan lakukan pembayaran tunai di kantor kami. Booking akan dikonfirmasi setelah admin menerima pembayaran.</p>
            @elseif ($b->isOnline())
                <p style="margin:0 0 12px;">Jika halaman pembayaran tertutup, Anda bisa membayar lagi dari menu Booking Saya.</p>
            @endif
            @break
        @case('paid')
            <p style="margin:0 0 12px;">Pembayaran untuk <b style="color:#0f1b2a;">{{ $b->package->name }}</b> sudah kami terima. E-ticket terlampir di email ini dan juga bisa diunduh dari dashboard Anda.</p>
            @break
        @case('cancelled')
            <p style="margin:0 0 12px;">Booking Anda untuk <b style="color:#0f1b2a;">{{ $b->package->name }}</b> sudah dibatalkan.</p>
            @break
        @case('expired')
            <p style="margin:0 0 12px;">Booking Anda untuk <b style="color:#0f1b2a;">{{ $b->package->name }}</b> kedaluwarsa karena pembayaran tidak diselesaikan tepat waktu. Silakan pesan ulang jika masih berminat.</p>
            @break
        @case('refund_requested')
            <p style="margin:0 0 12px;">Pengajuan pembatalan &amp; refund untuk <b style="color:#0f1b2a;">{{ $b->package->name }}</b> sudah kami terima dan akan diproses admin.</p>
            @break
        @case('refunded')
            <p style="margin:0 0 12px;">Refund untuk <b style="color:#0f1b2a;">{{ $b->package->name }}</b> sebesar <b>{{ $rp($b->paid_amount) }}</b> sudah diproses.</p>
            @break
        @case('refund_rejected')
            <p style="margin:0 0 12px;">Mohon maaf, pengajuan refund untuk <b style="color:#0f1b2a;">{{ $b->package->name }}</b> tidak dapat kami setujui. Booking Anda tetap aktif.</p>
            @break
        @case('dp_paid')
            <p style="margin:0 0 12px;">DP sebesar <b style="color:#0f1b2a;">{{ $rp($b->amountPaid()) }}</b> untuk <b style="color:#0f1b2a;">{{ $b->package->name }}</b> sudah kami terima. Kursi Anda sudah kami amankan.</p>
            @if ($b->balance_due_at)
                <p style="margin:0 0 12px; background:#fdf4e3; border-radius:12px; padding:12px 14px; color:#78350f;">Sisa tagihan <b>{{ $rp($b->balance()) }}</b> dilunasi paling lambat <b>{{ $b->balance_due_at->translatedFormat('d F Y') }}</b>. E-ticket dikirim setelah pelunasan.</p>
            @endif
            @break
        @case('balance_reminder')
            <p style="margin:0 0 12px;">Batas pelunasan booking <b style="color:#0f1b2a;">{{ $b->package->name }}</b> sudah dekat. Sisa tagihan <b>{{ $rp($b->balance()) }}</b> perlu dibayar paling lambat <b>{{ optional($b->balance_due_at)->translatedFormat('d F Y') }}</b>.</p>
            @if ($b->isOnline())
                <p style="margin:0 0 12px;">Anda bisa melunasinya langsung dari halaman Booking Saya.</p>
            @else
                <p style="margin:0 0 12px;">Silakan lakukan pelunasan di kantor kami atau hubungi admin.</p>
            @endif
            @break
        @case('rescheduled')
            <p style="margin:0 0 12px;">Jadwal tur <b style="color:#0f1b2a;">{{ $b->package->name }}</b> Anda sudah dipindahkan ke <b>{{ $start }} – {{ $end }}</b>. Detail terbaru ada di bawah ini.</p>
            @break
        @case('reminder')
            <p style="margin:0 0 12px;">Tur <b style="color:#0f1b2a;">{{ $b->package->name }}</b> Anda dimulai pada <b>{{ $start }}</b>. Jangan lupa membawa e-ticket (terlampir) dan kartu identitas.</p>
            @break
    @endswitch

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:20px 0; border:1px solid #e6e4dc; border-radius:14px; border-collapse:separate; overflow:hidden; font-size:14px;">
        @foreach ($rows as [$label, $value])
            <tr>
                <td style="padding:11px 16px; color:#6b7685; width:38%; {{ $loop->last ? '' : 'border-bottom:1px solid #f1f1ec;' }}">{{ $label }}</td>
                <td style="padding:11px 16px; color:#0f1b2a; font-weight:600; {{ $loop->last ? '' : 'border-bottom:1px solid #f1f1ec;' }}">{{ $value }}</td>
            </tr>
        @endforeach
        <tr>
            <td style="padding:14px 16px; background:#ecf7f5; color:#094c47; font-weight:700;">Total</td>
            <td style="padding:14px 16px; background:#ecf7f5; color:#094c47; font-weight:800; font-size:17px;">{{ $rp($b->paid_amount) }}</td>
        </tr>
    </table>

    <table role="presentation" cellpadding="0" cellspacing="0" style="margin:8px 0 4px;">
        <tr>
            <td style="background:#0f766e; border-radius:12px;">
                <a href="{{ route('user_booking') }}" style="display:inline-block; padding:13px 22px; color:#ffffff; font-weight:700; text-decoration:none; font-size:15px;">Lihat booking saya</a>
            </td>
        </tr>
    </table>
@endsection

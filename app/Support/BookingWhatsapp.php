<?php

namespace App\Support;

use App\Models\Booking;

/** Pesan & link WhatsApp ke pemesan, isinya menyesuaikan status booking. */
class BookingWhatsapp
{
    public static function message(Booking $b): string
    {
        $name = $b->user->name ?? 'Pelanggan';
        $pkg = $b->package->name ?? 'paket wisata';

        return match (true) {
            $b->isPending() => "Halo {$name}, kami dari TripSummit ingin mengingatkan booking {$b->invoice_no} untuk {$pkg} masih menunggu pembayaran."
                . ($b->expires_at ? ' Batas pembayaran: ' . $b->expires_at->translatedFormat('d M Y H:i') . '.' : ''),
            $b->isPaid() => "Halo {$name}, booking {$b->invoice_no} untuk {$pkg} sudah kami konfirmasi. E-ticket bisa diunduh di akun TripSummit Anda. Terima kasih!",
            $b->payment_status === Booking::REFUND_REQUESTED => "Halo {$name}, pengajuan refund untuk booking {$b->invoice_no} sedang kami proses.",
            default => "Halo {$name}, kami dari TripSummit ingin menghubungi Anda terkait booking {$b->invoice_no}.",
        };
    }

    public static function link(Booking $b): ?string
    {
        return Phone::whatsappLink($b->user->phone ?? null, self::message($b));
    }
}

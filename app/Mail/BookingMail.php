<?php

namespace App\Mail;

use App\Models\Booking;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Email notifikasi booking. $type: created, paid, cancelled, expired,
 * refund_requested, refunded, refund_rejected, reminder, dp_paid, balance_reminder, rescheduled.
 */
class BookingMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public const SUBJECTS = [
        'created' => 'Booking diterima - selesaikan pembayaran',
        'paid' => 'Pembayaran berhasil - E-Ticket Anda',
        'cancelled' => 'Booking dibatalkan',
        'expired' => 'Booking kedaluwarsa',
        'refund_requested' => 'Pengajuan refund diterima',
        'refunded' => 'Refund telah diproses',
        'refund_rejected' => 'Pengajuan refund ditolak',
        'reminder' => 'Pengingat: tur Anda dimulai sebentar lagi',
        'dp_paid' => 'DP diterima - kursi Anda sudah aman',
        'balance_reminder' => 'Pengingat pelunasan booking',
        'rescheduled' => 'Jadwal tur Anda diperbarui',
    ];

    public function __construct(public Booking $booking, public string $type)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: (self::SUBJECTS[$this->type] ?? 'Info booking') . ' (' . $this->booking->invoice_no . ')',
        );
    }

    public function content(): Content
    {
        $this->booking->loadMissing(['user', 'package', 'tour', 'participants']);

        return new Content(view: 'email.booking');
    }

    public function attachments(): array
    {
        if (!in_array($this->type, ['paid', 'reminder'], true)) {
            return [];
        }

        $booking = $this->booking->loadMissing(['user', 'package', 'tour', 'participants']);

        return [
            Attachment::fromData(
                fn () => Pdf::loadView('pdf.eticket', ['booking' => $booking])->output(),
                'e-ticket-' . $booking->invoice_no . '.pdf'
            )->withMime('application/pdf'),
        ];
    }
}

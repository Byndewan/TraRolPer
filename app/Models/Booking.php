<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    use HasFactory, SoftDeletes;

    // Status pembayaran / booking
    public const PENDING = 'Pending';                    // menunggu pembayaran (lunas atau DP) / approval admin
    public const PARTIAL = 'Partially Paid';             // DP sudah diterima, menunggu pelunasan
    public const COMPLETED = 'Completed';                // sudah lunas & terkonfirmasi
    public const REFUND_REQUESTED = 'Refund Requested';  // user minta batal setelah bayar
    public const REFUNDED = 'Refunded';
    public const CANCELLED = 'Cancelled';
    public const EXPIRED = 'Expired';
    public const FAILED = 'Failed';

    public const PLAN_FULL = 'full';
    public const PLAN_DP = 'dp';

    /** Metode yang dibayar lewat gateway online (pengguna membayar sendiri). */
    public const ONLINE_METHODS = ['Stripe', 'Duitku'];

    /** Status yang masih memakai kursi tur. */
    public const SEAT_HOLDING = [self::PENDING, self::PARTIAL, self::COMPLETED, self::REFUND_REQUESTED];

    /** Status booking yang masih berjalan (boleh dipindah jadwal / diubah pesertanya). */
    public const ACTIVE = [self::PENDING, self::PARTIAL, self::COMPLETED];

    protected $casts = [
        'expires_at' => 'datetime',
        'paid_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'reminder_sent_at' => 'datetime',
        'balance_due_at' => 'datetime',
        'balance_reminder_sent_at' => 'datetime',
    ];

    public function tour()
    {
        return $this->belongsTo(Tour::class);
    }

    public function package()
    {
        return $this->belongsTo(Package::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function participants()
    {
        return $this->hasMany(BookingParticipant::class);
    }

    public function voucher()
    {
        return $this->belongsTo(Voucher::class);
    }

    public function payments()
    {
        return $this->hasMany(BookingPayment::class)->orderBy('id');
    }

    public function createdByAdmin()
    {
        return $this->belongsTo(Admin::class, 'created_by_admin_id');
    }

    public function scopeHoldingSeats($query)
    {
        return $query->whereIn('payment_status', self::SEAT_HOLDING);
    }

    /**
     * Booking yang menunggu tindakan admin: pembayaran tunai yang perlu dikonfirmasi,
     * pengajuan refund, dan booking DP yang melewati batas pelunasan.
     */
    public function scopeNeedsAction($query)
    {
        return $query->where(fn ($w) => $w
            ->where(fn ($x) => $x->where('payment_status', self::PENDING)->where('payment_method', 'Cash'))
            ->orWhere('payment_status', self::REFUND_REQUESTED)
            ->orWhere(fn ($x) => $x->where('payment_status', self::PARTIAL)->where('balance_due_at', '<', now())));
    }

    public function isPending(): bool
    {
        return $this->payment_status === self::PENDING;
    }

    /** Lunas penuh. */
    public function isPaid(): bool
    {
        return $this->payment_status === self::COMPLETED;
    }

    public function isPartial(): bool
    {
        return $this->payment_status === self::PARTIAL;
    }

    /** Masih berjalan: menunggu bayar, sudah DP, atau lunas. */
    public function isActive(): bool
    {
        return in_array($this->payment_status, self::ACTIVE, true);
    }

    public function isDp(): bool
    {
        return $this->payment_plan === self::PLAN_DP;
    }

    public function isOnline(): bool
    {
        return in_array($this->payment_method, self::ONLINE_METHODS, true);
    }

    /** Total tagihan booking (kolom paid_amount menyimpan total setelah diskon). */
    public function total(): float
    {
        return (float) $this->paid_amount;
    }

    public function amountPaid(): float
    {
        return (float) $this->amount_paid;
    }

    public function balance(): float
    {
        return max(0, $this->total() - $this->amountPaid());
    }

    /** Jenis pembayaran berikutnya yang ditagihkan: full, dp, balance, atau null bila tidak ada tagihan. */
    public function nextPaymentType(): ?string
    {
        if ($this->isPending()) {
            return $this->isDp() && $this->amountPaid() < (float) $this->dp_amount ? BookingPayment::TYPE_DP : BookingPayment::TYPE_FULL;
        }
        if ($this->isPartial() && $this->balance() > 0) {
            return BookingPayment::TYPE_BALANCE;
        }

        return null;
    }

    /** Nominal yang harus dibayar sekarang (DP, pelunasan, atau seluruh total). */
    public function amountDueNow(): float
    {
        return match ($this->nextPaymentType()) {
            BookingPayment::TYPE_DP => max(0, (float) $this->dp_amount - $this->amountPaid()),
            BookingPayment::TYPE_FULL, BookingPayment::TYPE_BALANCE => $this->balance(),
            default => 0,
        };
    }

    /** Label & warna badge untuk ditampilkan di halaman user / admin. */
    public function statusLabel(): string
    {
        return [
            self::PENDING => $this->isDp() ? 'Menunggu DP' : 'Menunggu Pembayaran',
            self::PARTIAL => 'DP Dibayar',
            self::COMPLETED => 'Lunas',
            self::REFUND_REQUESTED => 'Pengajuan Refund',
            self::REFUNDED => 'Refund Selesai',
            self::CANCELLED => 'Dibatalkan',
            self::EXPIRED => 'Kedaluwarsa',
            self::FAILED => 'Gagal',
        ][$this->payment_status] ?? (string) $this->payment_status;
    }

    public function statusColor(): string
    {
        return [
            self::PENDING => '#0d6efd',
            self::PARTIAL => '#0f766e',
            self::COMPLETED => '#11af33',
            self::REFUND_REQUESTED => '#fd7e14',
            self::REFUNDED => '#6c757d',
            self::CANCELLED => '#dc3545',
            self::EXPIRED => '#ffc107',
            self::FAILED => '#dc3545',
        ][$this->payment_status] ?? '#6c757d';
    }

    /** Nada status untuk komponen .status-pill di tampilan front. */
    public function statusTone(): string
    {
        return [
            self::PENDING => 'warning',
            self::PARTIAL => 'primary',
            self::COMPLETED => 'success',
            self::REFUND_REQUESTED => 'info',
            self::CANCELLED => 'danger',
            self::FAILED => 'danger',
        ][$this->payment_status] ?? 'neutral';
    }

    public function paymentMethodLabel(): string
    {
        return self::methodLabel($this->payment_method);
    }

    public static function methodLabel(?string $method): string
    {
        return match ($method) {
            null, '' => '',
            'Cash' => __('Tunai'),
            'Transfer' => __('Transfer bank'),
            'Stripe' => __('Kartu (Stripe)'),
            'Duitku' => __('Duitku (VA / QRIS / e-wallet)'),
            // 'Midtrans' & 'PayPal' hanya ada di data booking lama
            'Midtrans', 'PayPal' => __('Non-tunai'),
            default => (string) $method,
        };
    }
}

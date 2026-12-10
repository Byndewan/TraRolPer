<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Satu transaksi pembayaran untuk sebuah booking (lunas, DP, atau pelunasan).
 * Pembayaran online membuat baris berstatus pending yang menjadi paid saat gateway mengonfirmasi.
 */
class BookingPayment extends Model
{
    public const PENDING = 'pending';
    public const PAID = 'paid';
    public const FAILED = 'failed';
    public const EXPIRED = 'expired';

    public const TYPE_FULL = 'full';
    public const TYPE_DP = 'dp';
    public const TYPE_BALANCE = 'balance';

    protected $guarded = ['id'];

    protected $casts = [
        'amount' => 'decimal:2',
        'expires_at' => 'datetime',
        'paid_at' => 'datetime',
    ];

    public function booking()
    {
        return $this->belongsTo(Booking::class)->withTrashed();
    }

    public function admin()
    {
        return $this->belongsTo(Admin::class);
    }

    public function isPaid(): bool
    {
        return $this->status === self::PAID;
    }

    public function typeLabel(): string
    {
        return [
            self::TYPE_FULL => 'Pelunasan penuh',
            self::TYPE_DP => 'Uang muka (DP)',
            self::TYPE_BALANCE => 'Pelunasan sisa',
        ][$this->type] ?? (string) $this->type;
    }

    public function statusLabel(): string
    {
        return [
            self::PENDING => 'Menunggu',
            self::PAID => 'Berhasil',
            self::FAILED => 'Gagal',
            self::EXPIRED => 'Kedaluwarsa',
        ][$this->status] ?? (string) $this->status;
    }

    public function methodLabel(): string
    {
        return Booking::methodLabel($this->method);
    }
}

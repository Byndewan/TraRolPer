<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Voucher extends Model
{
    protected $fillable = [
        'code', 'description', 'type', 'value', 'max_discount', 'min_purchase',
        'usage_limit', 'used_count', 'valid_from', 'valid_until', 'is_active',
    ];

    protected $casts = [
        'valid_from' => 'date',
        'valid_until' => 'date',
        'is_active' => 'boolean',
    ];

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    /**
     * Cek apakah voucher bisa dipakai untuk subtotal ini.
     * Mengembalikan pesan error, atau null jika valid.
     */
    public function invalidReason(float $subtotal): ?string
    {
        $today = now()->startOfDay();

        if (!$this->is_active) {
            return __('Kode voucher tidak aktif.');
        }
        if ($this->valid_from && $today->lt($this->valid_from)) {
            return __('Kode voucher belum berlaku.');
        }
        if ($this->valid_until && $today->gt($this->valid_until)) {
            return __('Kode voucher sudah kedaluwarsa.');
        }
        if ($this->usage_limit !== null && $this->used_count >= $this->usage_limit) {
            return __('Kuota kode voucher sudah habis.');
        }
        if ($this->min_purchase !== null && $subtotal < (float) $this->min_purchase) {
            return __('Minimal transaksi untuk voucher ini :amount.', ['amount' => 'Rp' . number_format($this->min_purchase, 0, ',', '.')]);
        }

        return null;
    }

    public function discountFor(float $subtotal): int
    {
        $discount = $this->type === 'percent'
            ? $subtotal * ((float) $this->value / 100)
            : (float) $this->value;

        if ($this->max_discount !== null) {
            $discount = min($discount, (float) $this->max_discount);
        }

        return (int) round(min($discount, $subtotal));
    }
}

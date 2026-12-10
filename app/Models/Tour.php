<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Model;

class Tour extends Model
{
    use HasFactory, SoftDeletes;

    public function package()
    {
        return $this->belongsTo(Package::class);
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    public function waitlists()
    {
        return $this->hasMany(TourWaitlist::class);
    }

    public function isUnlimited(): bool
    {
        return (int) $this->total_seat === -1;
    }

    /** Jumlah kursi yang sedang terpakai (booking pending/lunas/pengajuan refund). */
    public function bookedSeats(): int
    {
        return (int) Booking::where('tour_id', $this->id)->holdingSeats()->sum('total_person');
    }

    /** Sisa kursi; null berarti tidak terbatas. */
    public function remainingSeats(): ?int
    {
        return $this->isUnlimited() ? null : max(0, (int) $this->total_seat - $this->bookedSeats());
    }

    public function isBookingOpen(): bool
    {
        return $this->booking_end_date >= date('Y-m-d');
    }
}

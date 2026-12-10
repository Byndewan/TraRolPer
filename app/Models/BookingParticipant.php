<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BookingParticipant extends Model
{
    protected $fillable = ['booking_id', 'name', 'id_number', 'type'];

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }
}

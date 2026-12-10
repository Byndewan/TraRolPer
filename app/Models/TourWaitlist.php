<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TourWaitlist extends Model
{
    protected $fillable = ['tour_id', 'user_id', 'total_person', 'notified_at'];

    protected $casts = ['notified_at' => 'datetime'];

    public function tour()
    {
        return $this->belongsTo(Tour::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}

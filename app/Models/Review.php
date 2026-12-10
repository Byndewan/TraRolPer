<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Review extends Model
{

    use HasFactory, SoftDeletes;

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function package()
    {
        return $this->belongsTo(Package::class);
    }

    protected $casts = ['replied_at' => 'datetime'];

    public const PENDING = 'pending';
    public const APPROVED = 'approved';

    public function scopeApproved($query)
    {
        return $query->where('status', self::APPROVED);
    }

    /**
     * Tambah (+1) atau kurangi (-1) rating paket. Hanya ulasan yang disetujui yang dihitung.
     */
    public function applyToPackage(int $direction): void
    {
        if ($this->status !== self::APPROVED) {
            return;
        }

        $package = Package::withTrashed()->find($this->package_id);
        if (!$package) {
            return;
        }

        $package->total_rating = max(0, (int) $package->total_rating + $direction);
        $package->total_score = max(0, (int) $package->total_score + $direction * (int) $this->rating);
        $package->save();
    }
}

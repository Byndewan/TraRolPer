<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Model;

class Package extends Model
{
    use HasFactory, SoftDeletes;

    public function destination()
    {
        return $this->belongsTo(Destination::class);
    }

    public function package_itinerary()
    {
        return $this->hasMany(PackageItinerary::class);
    }

    public function package_photos()
    {
        return $this->hasMany(PackagePhoto::class);
    }

    public function package_videos()
    {
        return $this->hasMany(PackageVideo::class);
    }

    public function package_faqs()
    {
        return $this->hasMany(PackageFaq::class);
    }

    public function tours()
    {
        return $this->hasMany(Tour::class);
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function package_amenities()
    {
        return $this->hasMany(PackageAmenity::class);
    }

    public function wishlists()
    {
        return $this->hasMany(Wishlist::class);
    }

    /** Harga anak per orang; jika tidak diisi, anak membayar harga dewasa. */
    public function childPrice(): float
    {
        return $this->child_price !== null ? (float) $this->child_price : (float) $this->price;
    }

    public function averageRating(): float
    {
        return $this->total_rating > 0 ? round($this->total_score / $this->total_rating, 1) : 0;
    }

    public function accomodation()
    {
        return $this->hasMany(Accommodation::class);
    }
}

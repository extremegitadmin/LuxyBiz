<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TourPackageTier extends Model
{
    protected $guarded = [];
    protected $casts = ['highlights' => 'array'];

    public function package()
    {
        return $this->belongsTo(TourPackage::class, 'tour_package_id');
    }

    public function itineraries()
    {
        return $this->hasMany(TourTierItinerary::class)->orderBy('day_number');
    }

    /** Read-only filtered relations (use allInclusions() to create/delete). */
    public function inclusions()
    {
        return $this->hasMany(TourTierInclusion::class)->where('type', 'included');
    }

    public function exclusions()
    {
        return $this->hasMany(TourTierInclusion::class)->where('type', 'excluded');
    }

    public function allInclusions()
    {
        return $this->hasMany(TourTierInclusion::class);
    }

    /**
     * Price per traveller = tier price + season price for the travel date (base currency).
     */
    public function finalPriceForDate($date): float
    {
        $season = $this->package->seasonForDate($date);

        return (float) $this->price + ($season ? (float) $season->price : 0.0);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TourTierInclusion extends Model
{
    protected $guarded = [];

    public function tier()
    {
        return $this->belongsTo(TourPackageTier::class, 'tour_package_tier_id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TourPackageImage extends Model
{
    protected $guarded = [];

    public function package()
    {
        return $this->belongsTo(TourPackage::class, 'tour_package_id');
    }

    public function getUrlAttribute(): string
    {
        return asset($this->image_path);
    }
}

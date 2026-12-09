<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TourPackageFact extends Model
{
    protected $guarded = [];

    public function package()
    {
        return $this->belongsTo(TourPackage::class, 'tour_package_id');
    }
}

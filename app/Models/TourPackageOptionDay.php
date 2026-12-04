<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TourPackageOptionDay extends Model
{
    protected $guarded = [];

    public function packageOption()
    {
        return $this->belongsTo(TourPackageOption::class, 'tour_package_option_id');
    }
}
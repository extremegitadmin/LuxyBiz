<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TourPackageOptionSeason extends Model
{
    protected $guarded = [];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'price_inr' => 'decimal:2',
    ];

    public function packageOption()
    {
        return $this->belongsTo(TourPackageOption::class, 'tour_package_option_id');
    }
}
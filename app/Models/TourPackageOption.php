<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TourPackageOption extends Model
{
    protected $guarded = [];

    protected $casts = [
        'price_inr' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function tour()
    {
        return $this->belongsTo(Tour::class);
    }

    public function days()
    {
        return $this->hasMany(TourPackageOptionDay::class)
            ->orderBy('day_number');
    }

    public function seasons()
    {
        return $this->hasMany(TourPackageOptionSeason::class);
    }
}
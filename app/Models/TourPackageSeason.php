<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TourPackageSeason extends Model
{
    protected $guarded = [];
    protected $casts = ['start_date' => 'date', 'end_date' => 'date'];

    public function package()
    {
        return $this->belongsTo(TourPackage::class, 'tour_package_id');
    }

    public function scopeForDate($query, $date)
    {
        return $query->whereDate('start_date', '<=', $date)
                     ->whereDate('end_date', '>=', $date);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WellnessDuration extends Model
{
    protected $fillable = [
        'duration_label',
        'name',
        'min_days',
        'max_days',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'min_days' => 'integer',
        'max_days' => 'integer',
        'sort_order' => 'integer',
        'is_active' => 'boolean',
    ];
    
    public function packages(): HasMany
    {
        return $this->hasMany(TourPackage::class);
    }

    public function getDisplayNameAttribute(): string
    {
        return $this->duration_label . ' - ' . $this->name;
    }
}

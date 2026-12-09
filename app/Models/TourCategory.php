<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class TourCategory extends Model
{
    protected $guarded = [];
    protected $casts = ['status' => 'boolean', 'sort_order' => 'integer'];
    public function subcategories()
    {
        return $this->hasMany(
            TourSubcategory::class,
            'tour_category_id'
        );
    }
    // public function subcategories()
    // {
    //     return $this->hasMany(TourSubcategory::class);
    // }

    public function packages()
    {
        return $this->hasMany(TourPackage::class);
    }

    public function scopeActive($query)
    {
        return $query->where('status', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    public function getImageUrlAttribute(): ?string
    {
        return $this->image ? Storage::disk('public')->url($this->image) : null;
    }
}

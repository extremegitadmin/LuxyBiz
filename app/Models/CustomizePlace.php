<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomizePlace extends Model
{
    protected $fillable = ['name', 'description', 'price', 'is_active', 'sort_order', 'day_number'];

    protected function casts(): array
    {
        return ['price' => 'decimal:2', 'is_active' => 'boolean'];
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(CustomizePackage::class, 'customize_package_id');
    }
}
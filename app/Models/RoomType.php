<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RoomType extends Model
{
    public const MODES = ['percent', 'flat'];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'adults' => 'integer',
            'second_adult_value' => 'decimal:2',
            'free_children' => 'integer',
            'extra_child_fee' => 'decimal:2',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
            'is_system' => 'boolean',
        ];
    }

    public function scopeActive($q)
    {
        return $q->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }

    /** What the 2nd adult in this room pays, given the price of the 1st adult. Single rooms have none. */
    public function secondAdultAmount(float $firstAdultPrice): float
    {
        if ($this->adults < 2 || $this->second_adult_mode === null || $this->second_adult_value === null) {
            return 0.0;
        }

        $value = (float) $this->second_adult_value;

        return round($this->second_adult_mode === 'percent' ? $firstAdultPrice * $value / 100 : $value, 2);
    }
}

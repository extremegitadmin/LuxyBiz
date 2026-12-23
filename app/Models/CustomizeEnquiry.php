<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustomizeEnquiry extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['summary' => 'array', 'emailed_at' => 'datetime'];
    }

    /** The reference the visitor sees, for example ENQ-1. */
    public function getRefAttribute(): string
    {
        return 'ENQ-' . $this->id;
    }
}

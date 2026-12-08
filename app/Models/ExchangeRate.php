<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Last saved rate for a currency (1 INR = rate units). */
class ExchangeRate extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['rate' => 'decimal:8', 'rate_date' => 'date', 'fetched_at' => 'datetime'];
    }
}

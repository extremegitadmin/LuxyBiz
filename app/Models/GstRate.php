<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GstRate extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'rate' => 'decimal:2',
            'valid_from' => 'date:Y-m-d',
            'valid_to' => 'date:Y-m-d',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Current, Upcoming or Expired, as of the given day. */
    public function statusOn(\DateTimeInterface $day): string
    {
        $d = \Illuminate\Support\Carbon::instance($day)->startOfDay();
        if ($this->valid_from->gt($d)) {
            return 'Upcoming';
        }

        return $this->valid_to !== null && $this->valid_to->lt($d) ? 'Expired' : 'Current';
    }

    /** True once the period has started: the rate and start date are then locked, so past pricing is never rewritten. */
    public function hasStarted(?\DateTimeInterface $today = null): bool
    {
        return $this->valid_from->lte(\Illuminate\Support\Carbon::instance($today ?? now())->startOfDay());
    }
}

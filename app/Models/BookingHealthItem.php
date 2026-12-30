<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One Health & intake master entry ticked by the customer for a booking. Restricted: see the booking's Health and intake page. */
class BookingHealthItem extends Model
{
    protected $guarded = [];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(HealthIntakeItem::class, 'health_intake_item_id');
    }

    public function intakeItem()
    {
        return $this->belongsTo(HealthIntakeItem::class, 'health_intake_item_id');
    }
}

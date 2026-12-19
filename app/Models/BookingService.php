<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One arrangement of a booking that a supplier must confirm. */
class BookingService extends Model
{
    public const TYPES = ['hotel' => 'Hotel / resort', 'taxi' => 'Taxi / transfers', 'houseboat' => 'Houseboat', 'ayurveda' => 'Ayurveda centre', 'other' => 'Other'];
    public const STATUSES = ['pending' => 'Waiting for supplier', 'confirmed' => 'Confirmed', 'unavailable' => 'Not available'];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['confirmed_at' => 'datetime'];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? ucfirst($this->type);
    }
}

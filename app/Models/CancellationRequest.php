<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

/** A request to cancel a booking (Day 16). See the migration for what each column is for. */
class CancellationRequest extends Model
{
    use HasFactory;

    public const STATUSES = ['pending', 'approved', 'rejected', 'refunded', 'credited'];
    public const SOURCES = ['customer', 'staff'];

    /** Statuses that mean the request is still open (a booking can have only one open request). */
    public const OPEN = ['pending', 'approved'];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'requested_on' => 'date',
            'requested_at' => 'datetime',
            'calculated_refund' => 'decimal:2',
            'single_supplement' => 'decimal:2',
            'final_refund' => 'decimal:2',
            'calculation' => 'array',
            'decided_at' => 'datetime',
            'completed_at' => 'datetime',
            'customer_notified_at' => 'datetime',
        ];
    }

    public static function generateReference(): string
    {
        do {
            $ref = 'CR-' . now()->format('ymd') . '-' . Str::upper(Str::random(4));
        } while (static::query()->where('reference', $ref)->exists());

        return $ref;
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /** The travelers a partial request is about (empty for a whole-booking request). */
    public function travelers(): BelongsToMany
    {
        return $this->belongsToMany(BookingTraveler::class, 'cancellation_request_travelers')->withPivot('price')->withTimestamps();
    }

    /** True when only some travelers cancel and the booking continues. */
    public function isPartial(): bool
    {
        return $this->scope === 'travelers';
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function scopePending(Builder $q): Builder
    {
        return $q->where('status', 'pending');
    }

    public function scopeOpen(Builder $q): Builder
    {
        return $q->whereIn('status', self::OPEN);
    }

    /** The refund that will be paid: the override or approved amount if set, else what the rules calculated. */
    public function refundAmount(): float
    {
        return (float) ($this->final_refund ?? $this->calculated_refund);
    }

    public function isOverridden(): bool
    {
        return $this->final_refund !== null && round((float) $this->final_refund, 2) !== round((float) $this->calculated_refund, 2);
    }

    /** Days the request has waited (pending only). */
    public function waitingDays(): ?int
    {
        return $this->status === 'pending' ? (int) $this->created_at?->startOfDay()->diffInDays(now()->startOfDay()) : null;
    }

    /** Pending requests for the sidebar badge. Never breaks a page, even before the table exists. */
    public static function pendingCount(): int
    {
        try {
            return static::query()->where('status', 'pending')->count();
        } catch (\Throwable) {
            return 0;
        }
    }

    /**
     * What every audit entry about this request carries, so the log can be searched by request or by booking.
     * Money amounts, reasons and notes are added by the caller. Never add keys, links or card data here.
     *
     * @return array<string, mixed>
     */
    public function auditContext(): array
    {
        return [
            'subject_id' => $this->id,
            'subject_type' => 'CancellationRequest',
            'request_reference' => $this->reference,
            'booking_id' => $this->booking_id,
            'booking_reference' => $this->booking?->reference,
            'currency' => $this->currency,
        ];
    }
}

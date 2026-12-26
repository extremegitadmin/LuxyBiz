<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

/**
 * Owner: Asha (Bookings, Payments & Cancellations).
 */
class Booking extends Model
{
    use HasFactory;

    public const STATUSES = [
        'pending', 'availability_pending', 'supplier_pending', 'payment_pending', 'partially_confirmed', 'confirmed',
        'rejected', 'cancellation_requested', 'refund_processing', 'cancelled', 'completed',
    ];

    /** What staff and customers read. "pending" is the first step: the request has arrived. */
    public const STATUS_LABELS = [
        'pending' => 'Booking request received',
        'availability_pending' => 'Availability verification pending',
        'supplier_pending' => 'Supplier confirmation pending',
        'payment_pending' => 'Payment pending',
        'partially_confirmed' => 'Partially confirmed',
        'confirmed' => 'Confirmed',
        'rejected' => 'Rejected / unavailable',
        'cancellation_requested' => 'Cancellation requested',
        'refund_processing' => 'Refund processing',
        'cancelled' => 'Cancelled',
        'completed' => 'Completed',
    ];

    /** These bookings no longer hold seats on a departure. */
    public const RELEASED_STATUSES = ['cancelled', 'rejected', 'refund_processing'];
    public const PAYMENT_STATUSES = ['unpaid', 'partial', 'paid', 'refunded'];
    public const SOURCES = ['web', 'csr'];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'insurance_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'insurance_selected' => 'boolean',
            'gst_amount' => 'decimal:2',
            'gst_rate' => 'decimal:2',
            'group_discount_percent' => 'decimal:2',
            'exchange_rate' => 'decimal:8',
            'price_inr' => 'decimal:2',
            'first_adult_price_inr' => 'decimal:2',
            'travel_start_date' => 'date',
            'travel_end_date' => 'date',
            'exchange_rate_date' => 'date',
            'children_ages' => 'array',
            'price_breakdown' => 'array',
            'single_room_adjustment' => 'boolean',
            'single_room_flagged_at' => 'datetime',
            'single_room_settled_at' => 'datetime',
        ];
    }

    /** Unique reference such as LB-261103-AB12. */
    public static function generateReference(): string
    {
        do {
            $ref = 'LB-' . now()->format('ymd') . '-' . strtoupper(Str::random(4));
        } while (static::where('reference', $ref)->exists());

        return $ref;
    }
    public function startsOn(): ?\Illuminate\Support\Carbon
    {
        $d = $this->departure?->departs_on ?? $this->travel_start_date ?? $this->tour_date;

        return $d ? \Illuminate\Support\Carbon::parse($d)->startOfDay() : null;
    }

    /** The catalogue package this booking was made for (bookings made by package and date have no tour). */
    public function tourPackage(): BelongsTo
    {
        return $this->belongsTo(TourPackage::class, 'tour_package_id');
    }

    /** Name to show for what was booked: the tour, else the package. */
    public function displayTitle(): ?string
    {
        return $this->tour?->title ?? $this->tourPackage?->title;
    }
    public function package(): BelongsTo
    {
        return $this->belongsTo(TourPackage::class, 'tour_id');
    }

    // ---- Relations -------------------------------------------------------

    /** The customer. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Staff member who created a CSR-assisted booking. */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Works once Sini's Tour model is merged to develop. */
    public function tour(): BelongsTo
    {
        return $this->belongsTo(Tour::class);
    }

    /** Works once Sini's TourDeparture model is merged to develop. */
    public function departure(): BelongsTo
    {
        return $this->belongsTo(TourDeparture::class, 'tour_departure_id');
    }

    public function travelers(): HasMany
    {
        return $this->hasMany(BookingTraveler::class);
    }

    /** Health & intake master entries the customer ticked when booking (restricted data). */
    public function healthItems(): HasMany
    {
        return $this->hasMany(BookingHealthItem::class)->orderBy('id');
    }

    /** Travelers who are still travelling (not cancelled on their own). */
    public function activeTravelers(): HasMany
    {
        return $this->hasMany(BookingTraveler::class)->where('status', 'active');
    }

    /** What this traveler paid for the package. Old rows without a price get an equal share of the subtotal. */
    public function priceOf(BookingTraveler $traveler): float
    {
        if ($traveler->price !== null) {
            return (float) $traveler->price;
        }
        $count = max(1, (int) $this->travelers_count);

        return round((float) $this->subtotal / $count, 2);
    }

    public function leadTraveler(): HasOne
    {
        return $this->hasOne(BookingTraveler::class)->where('is_lead', true);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function changes(): HasMany
    {
        return $this->hasMany(BookingChange::class)->latest();
    }

    // ---- Money helpers ---------------------------------------------------

    /** Net amount the customer has paid: successful charges minus successful refunds. */
    public function paidAmount(): float
    {
        $charged = (float) $this->payments()->where('type', 'charge')->where('status', 'succeeded')->sum('amount');
        $refunded = (float) $this->payments()->where('type', 'refund')->where('status', 'succeeded')->sum('amount');

        return round($charged - $refunded, 2);
    }

    /** Recalculate payment_status from the payment rows. Call after recording a payment or refund. */
    public function syncPaymentStatus(): void
    {
        $charged = (float) $this->payments()->where('type', 'charge')->where('status', 'succeeded')->sum('amount');
        $refunded = (float) $this->payments()->where('type', 'refund')->where('status', 'succeeded')->sum('amount');
        $net = round($charged - $refunded, 2);

        $status = match (true) {
            $charged > 0 && $net <= 0 && $refunded > 0 => 'refunded',
            $net > 0 && $net >= (float) $this->total_amount => 'paid',
            $net > 0 => 'partial',
            default => 'unpaid',
        };

        $this->update(['payment_status' => $status]);

        // Once every arrangement is confirmed, payment decides between "payment pending" and "confirmed".
        app(\App\Services\Bookings\BookingStatusService::class)->recalculate($this, null, 'payment');
    }

    public function services(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(BookingService::class)->orderBy('id');
    }

    public function statusLogs(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(BookingStatusLog::class)->latest('id');
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucfirst(str_replace('_', ' ', (string) $this->status));
    }
    protected static function booted(): void
{
    static::creating(function (self $b) {
        $b->booking_date ??= now()->toDateString();
    });
    static::saving(function (self $b) {
    if ($b->tour_departure_id && ($b->tour_date === null || $b->isDirty('tour_departure_id'))) {
        $b->tour_date = \App\Models\TourDeparture::whereKey($b->tour_departure_id)->value('departs_on');
    }
});

static::saved(function (self $b) {
    // travelers follow the booking's tour date
    if ($b->wasChanged('tour_date')) {
        $b->travelers()->update(['tour_date' => $b->tour_date]);
    }
});
}
}

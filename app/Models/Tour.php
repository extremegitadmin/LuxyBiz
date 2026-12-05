<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tour extends Model
{
    public const STATUSES = ['draft', 'published', 'archived'];

    public const PACKAGE_TYPES = ['travel', 'wellness', 'combined'];

    public const CURRENCIES = ['USD', 'INR', 'EUR', 'GBP'];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'base_price' => 'decimal:2',
            'price_inr' => 'decimal:2',
            'senior_friendly' => 'boolean',
            'gallery' => 'array',
        ];
    }

    // Relationships

    public function objective(): BelongsTo
    {
        return $this->belongsTo(Objective::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(TourCategory::class, 'tour_category_id');
    }

    public function days(): HasMany
    {
        return $this->hasMany(TourDay::class)->orderBy('day_number');
    }

    public function packages(): HasMany
    {
        return $this->hasMany(TourPackage::class)->orderBy('sort_order');
    }

    public function departures(): HasMany
    {
        return $this->hasMany(TourDeparture::class)->orderBy('departs_on');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(TourImage::class)->orderBy('sort_order');
    }

    /**
     * Legacy parallel table relationship.
     * Keep temporarily for old records.
     * Do not use for new package creation.
     */
    public function packageOptions(): HasMany
    {
        return $this->hasMany(TourPackageOption::class);
    }

    // Scopes

    public function scopePublished($query)
    {
        return $query->where('status', 'published');
    }

    // Tour information fields

    public function lines(string $field): array
    {
        if (! in_array($field, ['highlights', 'inclusions', 'exclusions'], true)) {
            return [];
        }

        $lines = preg_split('/\R/u', (string) $this->{$field}) ?: [];

        return array_values(
            array_filter(
                array_map('trim', $lines),
                fn ($line) => $line !== ''
            )
        );
    }

    /**
     * Get the tour's general travel information.
     */
    public function travelInformation(): array
    {
        return [
            'duration_days' => $this->duration_days,
            'starts_ends' => $this->starts_ends,
            'best_months' => $this->best_months,
            'pace' => $this->pace,
            'accommodation' => $this->accommodation,
            'travelling_as' => $this->travelling_as,
        ];
    }
}

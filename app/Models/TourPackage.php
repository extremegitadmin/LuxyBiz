<?php

namespace App\Models;
use App\Models\WellnessDuration;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TourPackage extends Model
{
    // protected $fillable = [
    //     'tour_id',
    //     'name',
    //     'package_type',
    //     'travel_tier',
    //     'wellness_duration',
    //     'wellness_duration_id',
    //     'duration_label',
    //     'price',
    //     'description',
    //     'inclusions',
    //     'exclusions',
    //     'override_itinerary',
    //     'override_inclusions',
    //     'override_exclusions',
    //     'is_active',
    //     'sort_order',
    // ];
    protected $fillable = [
    'tour_id',
    'name',
    'package_type',
    'travel_tier',
    'wellness_duration',
    'wellness_duration_id',
    'duration_label',
    'price',
    'description',
    'inclusions',
    'exclusions',
    'override_itinerary',
    'override_inclusions',
    'override_exclusions',
    'is_active',
    'sort_order',
];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
            'override_itinerary' => 'boolean',
            'override_inclusions' => 'boolean',
            'override_exclusions' => 'boolean',
        ];
    }

    public function tour(): BelongsTo
    {
        return $this->belongsTo(Tour::class);
    }

    public function wellnessDuration(): BelongsTo
    {
        return $this->belongsTo(WellnessDuration::class);
    }

    public function days(): HasMany
    {
        return $this->hasMany(TourPackageDay::class)
            ->orderBy('day_number');
    }

    public function seasons(): HasMany
    {
        return $this->hasMany(TourPackageSeason::class)
            ->orderBy('start_date');
    }

    public function effectiveDays()
    {
        return $this->override_itinerary
            ? $this->days
            : $this->tour->days;
    }

    public function effectiveInclusions(): string
    {
        return $this->override_inclusions
            ? (string) $this->inclusions
            : (string) $this->tour->inclusions;
    }

    public function effectiveExclusions(): string
    {
        return $this->override_exclusions
            ? (string) $this->exclusions
            : (string) $this->tour->exclusions;
    }
}

<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use App\Models\Objective;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class TourPackage extends Model
{
    protected $guarded = [];
    protected $casts = [ 'is_featured' => 'boolean'];
    public function objective(): BelongsTo
    {
        return $this->belongsTo(Objective::class);
    }
    public function usesTiers(): bool
    {
        return $this->category?->usesTiers() ?? true;
    }

    /** The default price, or the configured fallback when it is empty. */
    public function effectiveDefaultPrice(): float
    {
        return (float) ($this->default_price ?? config('tour.default_price', 0));
    }

    /** Itinerary and includes / excludes of packages without tiers. */
    public function itineraries()
    {
        return $this->hasMany(TourPackageItinerary::class)->orderBy('day_number');
    }

    public function inclusions()
    {
        return $this->hasMany(TourPackageInclusion::class)->where('type', 'included');
    }

    public function exclusions()
    {
        return $this->hasMany(TourPackageInclusion::class)->where('type', 'excluded');
    }

    public function allInclusions()
    {
        return $this->hasMany(TourPackageInclusion::class);
    }

    public function category()
    {
        return $this->belongsTo(TourCategory::class, 'tour_category_id');
    }

    public function subcategory()
    {
        return $this->belongsTo(TourSubcategory::class, 'tour_subcategory_id');
    }

    public function images()
    {
        return $this->hasMany(TourPackageImage::class)->orderBy('sort_order');
    }

    public function facts()
    {
        return $this->hasMany(TourPackageFact::class)->orderBy('sort_order');
    }

    public function seasons()
    {
        return $this->hasMany(TourPackageSeason::class)->orderBy('start_date');
    }

    public function tiers()
    {
        return $this->hasMany(TourPackageTier::class)->orderBy('sort_order');
    }

    // public function scopeActive($query)
    // {
    //     return $query->where('status', true);
    // }

    // public function scopeFeatured($query)
    // {
    //     return $query->where('is_featured', true);
    // }

    /** Listing card image: the cover image, else the first gallery image. */
    public function getCoverUrlAttribute(): ?string
    {
        if ($this->cover_image) {
            return Storage::disk('public')->url($this->cover_image);
        }

        $first = $this->images->first();

        return $first ? $first->url : null;
    }

    /** Lowest tier price in the base currency ("from" price on cards). */
    public function startingPrice(): ?float
    {
        if (! $this->usesTiers()) {
            return $this->effectiveDefaultPrice();
        }

        $min = $this->tiers()->min('price');

        return $min === null ? null : (float) $min;
    }

    /**
     * The season (if any) that covers the given travel date.
     */
    public function seasonForDate($date): ?TourPackageSeason
    {
        return $this->seasons()->forDate($date)->first();
    }

    /**
     * Every tier with its price for the given travel date.
     *
     *   price per traveller = tier price + season price   (season price is 0 when no season matches)
     *   total               = price per traveller x travellers
     *
     * $date may be null (no season applied). Amounts are converted to $currency
     * using the stored daily rate; an unknown currency falls back to the base currency.
     */
    public function pricesForDate($date = null, ?string $currency = null, int $travellers = 1): array
    {
        $base     = config('tour.base_currency', 'INR');
        $currency = strtoupper($currency ?: $base);
        $rate     = TourExchangeRate::rateFor($currency);

        if ($rate === null) {
            $currency = $base;
            $rate     = 1.0;
        }

        $convert     = fn (float $amount) => round($amount * $rate, 2);
        $travellers  = max(1, $travellers);
        $season      = $date ? $this->seasonForDate($date) : null;
        $seasonPrice = $season ? (float) $season->price : 0.0;

        $result = [
            'date'          => $date ? Carbon::parse($date)->toDateString() : null,
            'currency'      => $currency,
            'base_currency' => $base,
            'rates_date'    => $currency === $base ? null : TourExchangeRate::ratesDate(),
            'travellers'    => $travellers,
            'season'        => $season ? [
                'id'    => $season->id,
                'name'  => $season->name,
                'price' => $convert($seasonPrice),
            ] : null,
            'tiers'         => $this->tiers->map(function ($tier) use ($seasonPrice, $convert, $travellers) {
                $perTraveller = (float) $tier->price + $seasonPrice;

                return [
                    'id'           => $tier->id,
                    'name'         => $tier->name,
                    'tier_price'   => $convert((float) $tier->price),
                    'season_price' => $convert($seasonPrice),
                    'final_price'  => $convert($perTraveller),            // per traveller
                    'total_price'  => $convert($perTraveller * $travellers),
                ];
            })->values()->all(),
        ];

        // No tiers: the season price is the price; without a matching season, the default price.
        if (! $this->usesTiers()) {
            $perTraveller    = $season ? $seasonPrice : $this->effectiveDefaultPrice();
            $result['tiers'] = [];
            $result['price'] = [
                'final_price' => $convert($perTraveller),
                'total_price' => $convert($perTraveller * $travellers),
            ];
        }

        return $result;
    }
}

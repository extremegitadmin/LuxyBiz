<?php

namespace App\Services\Pricing;

use App\Models\TourPackage;
use App\Models\TourPackageTier;
use App\Services\Currency\ExchangeRateService;
use App\Services\Masters\GstRateService;
use Illuminate\Support\Carbon;

/**
 * The one place that prices a booking (client pricing structure, Dec 2026).
 *
 *  1. Season: the package's price for the travel start date (several date windows per package, prices in INR).
 *  2. Booking type: Single (1 adult), Couple (2 adults, adult price x 2), Family (adults and children),
 *     Group (from the minimum group size; optional group discount in percent).
 *  3. Traveller price by age on the travel start date: under 6 free (hotel charges may apply), 6 to 12 pay the adult price
 *     less the child discount (30%), 13 and older pay the full adult price.
 *  4. Group discount: taken off every traveller's price, so each traveller keeps their own price (needed for single cancellations).
 *  5. GST: the rate valid on the travel start date, added on top of the subtotal.
 *  6. Currency: converted from INR with the saved exchange rate. The rate is returned so the booking can keep it.
 * Rooms no longer change the price. The room mode is still stored with the booking.
 */
class PricingEngine
{
    public const ROOM_MODES = ['shared', 'private'];
    public const TYPES = ['single' => 'Single', 'couple' => 'Couple', 'family' => 'Family', 'group' => 'Group'];

    public function __construct(private readonly GstRateService $gst, private readonly ExchangeRateService $rates)
    {
    }

    /**
     * @param  list<int>  $childAges  ages of everyone who is not a paying-adult row (children and teenagers)
     * @param  ?string  $bookingType  single|couple|family|group; null picks it from the travellers
     * @param  ?float  $groupDiscountPercent  group bookings only; null uses config('pricing.group_discount_percent')
     * @param  ?TourPackageTier  $tier  Silver/Gold/Platinum for travel packages; may be left out when the package has one tier only (wellness)
     *
     * @throws \DomainException  with a message that is safe to show to the customer
     */
    public function price(TourPackage $package, \DateTimeInterface|string $travelStart, int $adults, array $childAges, string $roomMode, string $currency, ?string $bookingType = null, ?float $groupDiscountPercent = null, ?TourPackageTier $tier = null): PriceBreakdown
    {
        $start = Carbon::parse($travelStart)->startOfDay();
        $currency = strtoupper($currency);

        if ($adults < 1) {
            throw new \DomainException('At least one adult must travel.');
        }
        if (! in_array($roomMode, self::ROOM_MODES, true)) {
            throw new \DomainException('Choose shared rooms or separate private rooms.');
        }

        $freeUnder = (int) config('pricing.child_free_under_age', 6);
        $discountUpTo = (int) config('pricing.child_discount_up_to_age', 12);
        $discountPct = min(100, max(0, (float) config('pricing.child_discount_percent', 30)));
        $maxChildAge = (int) config('pricing.max_child_age', 17);
        foreach ($childAges as $age) {
            if (! is_int($age) || $age < 0) {
                throw new \DomainException('Enter each child\'s age as a whole number.');
            }
            if ($age > $maxChildAge) {
                throw new \DomainException('A traveller aged ' . ($maxChildAge + 1) . ' or older is added as an adult.');
            }
        }

        $total = $adults + count($childAges);
        $type = $this->bookingType($bookingType, $adults, count($childAges), $total);
        $groupPct = 0.0;
        if ($type === 'group') {
            $groupPct = (float) min(100, max(0, $groupDiscountPercent ?? (float) config('pricing.group_discount_percent', 0)));
        }

        [$first, $season, $tier] = $this->firstAdultPrice($package, $start, $tier);

        $gstRow = $this->gst->rateOn($start);
        if (! $gstRow) {
            throw new \DomainException('The tax rate for ' . $start->format('d M Y') . ' is not set up yet. Please contact us to book this date.');
        }
        $gstRate = (float) $gstRow->rate;

        $after = fn (float $base) => round($base * (100 - $groupPct) / 100, 2);   // group discount, per traveller

        // One line per traveler, in INR.
        $inrLines = [];
        for ($i = 0; $i < $adults; $i++) {
            $inrLines[] = ['type' => 'adult', 'age' => null, 'price_inr' => $after($first), 'label' => 'Adult ' . ($i + 1)];
        }
        $hotelNote = false;
        foreach (array_values($childAges) as $i => $age) {
            if ($age < $freeUnder) {
                $base = 0.0;
                $note = 'free, hotel charges may apply';
                $hotelNote = true;
            } elseif ($age <= $discountUpTo) {
                $base = round($first * (100 - $discountPct) / 100, 2);
                $note = rtrim(rtrim(number_format($discountPct, 2, '.', ''), '0'), '.') . '% child discount';
            } else {
                $base = $first;
                $note = 'adult price';
            }
            $inrLines[] = ['type' => 'child', 'age' => $age, 'price_inr' => $after($base), 'label' => 'Child ' . ($i + 1) . ' (age ' . $age . ', ' . $note . ')'];
        }

        $subtotalInr = round(array_sum(array_column($inrLines, 'price_inr')), 2);
        $gstInr = round($subtotalInr * $gstRate / 100, 2);

        $fx = $this->rates->rateFor($currency);
        $lines = [];
        foreach ($inrLines as $l) {
            $lines[] = ['type' => $l['type'], 'label' => $l['label'], 'age' => $l['age'], 'price_inr' => $l['price_inr'], 'price' => round($l['price_inr'] * $fx['rate'], 2)];
        }
        $subtotal = round(array_sum(array_column($lines, 'price')), 2);
        $gstAmount = round($subtotal * $gstRate / 100, 2);

        return new PriceBreakdown(
            lines: $lines, currency: $currency, subtotalInr: $subtotalInr, gstInr: $gstInr,
            subtotal: $subtotal, gstAmount: $gstAmount, total: round($subtotal + $gstAmount, 2), gstRate: $gstRate, exchangeRate: $fx['rate'],
            meta: [
                'package_id' => $package->id, 'package_name' => $package->title, 'tier' => $tier?->name, 'tier_id' => $tier?->id,
                'season' => $season, 'travel_start' => $start->toDateString(), 'travel_end' => $this->endDate($package, $start)->toDateString(),
                'room_mode' => $roomMode, 'adults' => $adults, 'children' => count($childAges), 'children_ages' => array_values($childAges),
                'first_adult_inr' => $first, 'booking_type' => $type, 'group_discount_percent' => $groupPct, 'hotel_charges_note' => $hotelNote,
                'rate_date' => $fx['rate_date'], 'rate_stale' => $fx['stale'], 'rate_old' => $fx['old'],
            ],
        );
    }

    /**
     * Adult price for this package, tier and date, in INR, plus the season's name and the tier used.
     * Catalogue rule: price = tier price + the season's add-on for the travel date (0 when no season covers it).
     *
     * @return array{0: float, 1: ?string, 2: ?TourPackageTier}  (no tier for wellness packages)
     *
     * @throws \DomainException
     */
    public function firstAdultPrice(TourPackage $package, Carbon $start, ?TourPackageTier $tier = null): array
    {
        if ($tier && (int) $tier->tour_package_id !== (int) $package->id) {
            throw new \DomainException('That tier does not belong to this package.');
        }
        if (! $tier) {
            $tiers = $package->tiers()->get();
            if ($tiers->count() === 1) {
                $tier = $tiers->first();
            } elseif ($tiers->isEmpty()) {
                // Wellness packages have no tiers: the season's price is the price for its dates, and the package's default price covers the rest.
                if (! $package->usesTiers()) {
                    $season = $package->seasonForDate($start->toDateString());
                    $price = round($season ? (float) $season->price : $package->effectiveDefaultPrice(), 2);
                    if ($price <= 0) {
                        throw new \DomainException('This package has no price for ' . $start->format('d M Y') . '. Please choose another date.');
                    }

                    return [$price, $season?->name, null];
                }
                throw new \DomainException('This package has no price yet. Please contact us.');
            } else {
                throw new \DomainException('Choose a package tier (' . $tiers->pluck('name')->implode(', ') . ').');
            }
        }

        $season = $package->seasonForDate($start->toDateString());
        $price = round((float) $tier->price + ($season ? (float) $season->price : 0.0), 2);
        if ($price <= 0) {
            throw new \DomainException('This package has no price for ' . $start->format('d M Y') . '. Please choose another date.');
        }

        return [$price, $season?->name, $tier];
    }

    /**
     * The booking type: the chosen one when it fits the travellers, else the one the travellers fit.
     *
     * @throws \DomainException
     */
    public function bookingType(?string $chosen, int $adults, int $children, int $total): string
    {
        $famMin = (int) config('pricing.family_min_travelers', 2);
        $famMax = (int) config('pricing.family_max_travelers', 4);
        $grpMin = (int) config('pricing.group_min_travelers', 3);
        $grpMax = (int) config('pricing.group_max_travelers', 6);
        if ($total > $grpMax) {
            throw new \DomainException('For more than ' . $grpMax . ' travellers please contact customer support.');
        }
        if ($chosen === null || $chosen === '') {
            return match (true) {
                $children === 0 && $adults === 1 => 'single',
                $children === 0 && $adults === 2 => 'couple',
                $children > 0 && $total <= $famMax => 'family',
                default => 'group',
            };
        }
        if (! isset(self::TYPES[$chosen])) {
            throw new \DomainException('Choose Single, Couple, Family or Group.');
        }
        $ok = match ($chosen) {
            'single' => $adults === 1 && $children === 0,
            'couple' => $adults === 2 && $children === 0,
            'family' => $total >= $famMin && $total <= $famMax,
            'group' => $total >= $grpMin && $total <= $grpMax,
        };
        if (! $ok) {
            throw new \DomainException(match ($chosen) {
                'single' => 'Single is for one adult travelling alone.',
                'couple' => 'Couple is for exactly two adults.',
                'family' => 'Family bookings need ' . $famMin . ' to ' . $famMax . ' travellers in total.',
                'group' => 'Group bookings need ' . $grpMin . ' to ' . $grpMax . ' travellers in total.',
            });
        }

        return $chosen;
    }

    /** Last day of the trip: start plus the package's number of days (falls back to the tour's duration text, e.g. "5 Days"). */
    public function endDate(TourPackage $package, Carbon $start): Carbon
    {
        $days = (int) ($package->days ?? 0);
        if ($days < 1 && preg_match('/(\d{1,3})/', (string) ($package->tour?->duration_days ?? ''), $m)) {
            $days = (int) $m[1];
        }

        return $days >= 1 ? $start->copy()->addDays($days - 1) : $start->copy();
    }
}

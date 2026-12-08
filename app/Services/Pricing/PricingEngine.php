<?php

namespace App\Services\Pricing;

use App\Models\RoomType;
use App\Models\TourPackage;
use App\Services\Currency\ExchangeRateService;
use App\Services\Masters\GstRateService;
use Illuminate\Support\Carbon;

/**
 * The one place that prices a booking (client Requirements Specification).
 *
 *  1. Season: the package's price for the travel start date (several date windows per package, prices in INR).
 *  2. Guests: children under 12 are free, at most 1 free child per paying adult. Anyone 12 or older is an adult.
 *  3. Rooms: Shared (default) pairs adults: a pair costs 1st-adult price + twin rate, a leftover adult pays the full price.
 *            Separate private rooms: every adult pays the full price.
 *     Example with 10,000 and a 50% twin rate: 1 adult 10,000; 2 shared 15,000; 3 shared 25,000; 2 private 20,000.
 *  4. GST: the rate that was valid on the travel start date, added on top of the subtotal.
 *  5. Currency: converted from INR with the saved exchange rate. The rate is returned so the booking can keep it.
 */
class PricingEngine
{
    public const ROOM_MODES = ['shared', 'private'];

    public function __construct(private readonly GstRateService $gst, private readonly ExchangeRateService $rates)
    {
    }

    /**
     * @param  list<int>  $childAges  ages of the children (all must be under the free-child age)
     *
     * @throws \DomainException  with a message that is safe to show to the customer
     */
    public function price(TourPackage $package, \DateTimeInterface|string $travelStart, int $adults, array $childAges, string $roomMode, string $currency): PriceBreakdown
    {
        $start = Carbon::parse($travelStart)->startOfDay();
        $currency = strtoupper($currency);

        if ($adults < 1) {
            throw new \DomainException('At least one adult must travel.');
        }
        if (! in_array($roomMode, self::ROOM_MODES, true)) {
            throw new \DomainException('Choose shared rooms or separate private rooms.');
        }

        $freeUnder = (int) config('pricing.free_child_under_age', 12);
        $perAdult = max(0, (int) config('pricing.free_children_per_adult', 1));
        foreach ($childAges as $age) {
            if (! is_int($age) || $age < 0) {
                throw new \DomainException('Enter each child\'s age as a whole number.');
            }
            if ($age >= $freeUnder) {
                throw new \DomainException("A traveler aged $freeUnder or older is counted as an adult. Children must be under $freeUnder.");
            }
        }
        if (count($childAges) > $adults * $perAdult) {
            $max = $adults * $perAdult;
            throw new \DomainException('Children under ' . $freeUnder . ' travel free, up to ' . $perAdult . ' per paying adult. With ' . $adults . ' ' . ($adults === 1 ? 'adult' : 'adults') . ' you can bring ' . $max . ' ' . ($max === 1 ? 'child' : 'children') . '. Add another adult to bring more.');
        }

        [$first, $season] = $this->firstAdultPrice($package, $start);
        $twin = $this->twinPrice($package, $first);

        $gstRow = $this->gst->rateOn($start);
        if (! $gstRow) {
            throw new \DomainException('The tax rate for ' . $start->format('d M Y') . ' is not set up yet. Please contact us to book this date.');
        }
        $gstRate = (float) $gstRow->rate;

        // One line per traveler, in INR.
        $inrLines = [];
        for ($i = 0; $i < $adults; $i++) {
            $isTwinPartner = $roomMode === 'shared' && $i % 2 === 1;
            $inrLines[] = ['type' => 'adult', 'age' => null, 'price_inr' => $isTwinPartner ? $twin : $first,
                'label' => 'Adult ' . ($i + 1) . ($isTwinPartner ? ' (twin sharing)' : ($roomMode === 'shared' && $adults % 2 === 1 && $i === $adults - 1 && $adults > 1 ? ' (single room)' : ''))];
        }
        foreach (array_values($childAges) as $i => $age) {
            $inrLines[] = ['type' => 'child', 'age' => $age, 'price_inr' => 0.0, 'label' => 'Child ' . ($i + 1) . ' (age ' . $age . ', free)'];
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
                'package_id' => $package->id, 'package_name' => $package->name, 'tier' => $package->travel_tier,
                'season' => $season, 'travel_start' => $start->toDateString(), 'travel_end' => $this->endDate($package, $start)->toDateString(),
                'room_mode' => $roomMode, 'adults' => $adults, 'children' => count($childAges), 'children_ages' => array_values($childAges),
                'first_adult_inr' => $first, 'twin_inr' => $twin,
                'rate_date' => $fx['rate_date'], 'rate_stale' => $fx['stale'], 'rate_old' => $fx['old'],
            ],
        );
    }

    /**
     * Price of the 1st adult for this package on this date, in INR, and the season's name.
     *
     * @return array{0: float, 1: ?string}
     */
    public function firstAdultPrice(TourPackage $package, Carbon $start): array
    {
        $season = $package->seasons()->whereDate('start_date', '<=', $start->toDateString())->whereDate('end_date', '>=', $start->toDateString())
            ->orderBy('start_date')->orderBy('id')->first();

        if ($season && (float) $season->price > 0) {
            return [round((float) $season->price, 2), (string) $season->season_name];
        }
        if ((float) $package->price > 0) {
            return [round((float) $package->price, 2), null];   // no season window covers the date: the package's standard price
        }

        throw new \DomainException('This package has no price for ' . $start->format('d M Y') . '. Please choose another date.');
    }

    /**
     * What the 2nd adult in a shared room pays, in INR.
     * The package's own twin rate wins (columns twin_mode and twin_value, when the catalogue has them);
     * otherwise the "Twin" room type of the Room types master (percent or flat).
     */
    public function twinPrice(TourPackage $package, float $first): float
    {
        $mode = $package->getAttribute('twin_mode');
        $value = $package->getAttribute('twin_value');
        if (in_array($mode, RoomType::MODES, true) && is_numeric($value)) {
            return round($mode === 'percent' ? $first * (float) $value / 100 : (float) $value, 2);
        }

        $room = RoomType::query()->where('code', 'twin')->where('is_active', true)->first();
        if (! $room || $room->second_adult_mode === null) {
            throw new \DomainException('The twin-sharing rate is not set up yet. Please contact us to book.');
        }

        return $room->secondAdultAmount($first);
    }

    /** Last day of the trip: start plus the number of days in the package or tour duration ("5 Days", "7 Days / 6 Nights"). */
    public function endDate(TourPackage $package, Carbon $start): Carbon
    {
        $text = (string) ($package->duration_label ?: $package->tour?->duration_days);
        if (preg_match('/(\d{1,3})/', $text, $m) && (int) $m[1] >= 1) {
            return $start->copy()->addDays((int) $m[1] - 1);
        }

        return $start->copy();
    }
}

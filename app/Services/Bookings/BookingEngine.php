<?php

namespace App\Services\Bookings;

use App\Models\Booking;
use App\Models\BookingTraveler;
use App\Models\Tour;
use App\Models\TourDeparture;
use App\Models\TourPackage;
use App\Models\TourPackageTier;
use App\Models\User;
use App\Services\Pricing\PricingEngine;
use App\Support\SafeAudit;
use Illuminate\Support\Facades\DB;

/**
 * The one place that prices, checks seats and creates a booking (Day 27).
 * The staff (assisted) booking form uses it with source "csr". The public website checkout must use the same
 * methods with source "web", so a customer and a CSR always get the same price, the same seat check and the same record.
 * Rule failures throw a DomainException whose message is safe to show to the person booking.
 */
class BookingEngine
{
    public const SOURCES = ['web', 'csr'];

    public function __construct(private readonly ?PricingEngine $pricing = null)
    {
    }

    private function pricing(): PricingEngine
    {
        return $this->pricing ?? app(PricingEngine::class);
    }

    /** Validation rules for the request. The public checkout can reuse them as they are. */
    public static function rules(): array
    {
        $max = (int) config('booking.max_travelers', 10);

        return [
            'tour_id' => ['required_without:travel_start_date', 'nullable', 'integer'],
            'tour_departure_id' => ['required_without:travel_start_date', 'nullable', 'integer'],
            'travel_start_date' => ['nullable', 'date'],   // booking by package and date (no departure)
            'insurance_selected' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'travelers' => ['required', 'array', 'min:1', 'max:' . $max],
            'travelers.*.full_name' => ['required', 'string', 'max:140'],
            'travelers.*.nationality' => ['nullable', 'string', 'max:80'],
            'travelers.*.date_of_birth' => ['nullable', 'date', 'before:today', 'after:1900-01-01'],
            'travelers.*.email' => ['nullable', 'email:rfc', 'max:160'],
            'travelers.*.phone' => ['nullable', 'string', 'max:30'],
            // Priced by package (season, guests, room mode, GST, currency). Without tour_package_id the old flat price is used.
            'tour_package_id' => ['nullable', 'integer'],
            'room_mode' => ['nullable', 'in:shared,private'],
            'booking_type' => ['nullable', 'in:single,couple,family,group'],
            'tour_package_tier_id' => ['nullable', 'integer', 'exists:tour_package_tiers,id'],
            'group_discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'currency' => ['nullable', 'string', 'size:3'],
            'travelers.*.type' => ['nullable', 'in:adult,child'],
            'travelers.*.age' => ['nullable', 'integer', 'min:0', 'max:120'],
        ];
    }

    /** Seats still free on a departure: capacity minus travelers on bookings that are not cancelled. */
    public function seatsLeft(TourDeparture $departure): ?int
    {
        if ($departure->capacity === null) {
            return null;   // blank capacity = no seat limit
        }
        $booked = (int) Booking::query()->where('tour_departure_id', $departure->id)->whereNotIn('status', Booking::RELEASED_STATUSES)->sum('travelers_count');

        return max(0, (int) $departure->capacity - $booked);
    }

    /** The last departure date that can still be booked today: today plus the tour's cut-off days. */
    public function earliestBookableDate(Tour $tour): \Illuminate\Support\Carbon
    {
        return now()->startOfDay()->addDays($this->cutoffDays($tour));
    }

    /** Days before departure when booking closes: the tour's own number, or the default (config/booking.php, 5). */
    public function cutoffDays(Tour $tour): int
    {
        return max(0, (int) ($tour->getAttribute('booking_cutoff_days') ?? config('booking.cutoff_days', 5)));
    }

    /** Departures a customer can book today: published tour, open, in the future, with seats. */
    public function bookableDepartures(Tour $tour, bool $ignoreCutoff = false): \Illuminate\Support\Collection
    {
        if ($tour->status !== 'published') {
            return collect();
        }

        $from = $ignoreCutoff ? now()->startOfDay()->addDay() : $this->earliestBookableDate($tour)->max(now()->startOfDay()->addDay());

        return $tour->departures()->where('status', 'open')->whereDate('departs_on', '>=', $from->toDateString())->orderBy('departs_on')->get()
            ->map(fn (TourDeparture $d) => [
                'departure' => $d, 'seats_left' => $this->seatsLeft($d), 'unit_price' => $this->unitPrice($tour, $d),
                'inside_cutoff' => $d->departs_on->lt($this->earliestBookableDate($tour)),
            ])
            ->filter(fn ($row) => $row['seats_left'] === null || $row['seats_left'] > 0)
            ->values();
    }

    public function unitPrice(Tour $tour, TourDeparture $departure): float
    {
        return round((float) ($departure->price_override ?? $tour->base_price), 2);
    }

    public function insuranceFor(string $currency, int $travelers): float
    {
        if (! config('booking.insurance_enabled', false)) {
            return 0.0;   // client: no insurance is offered; customers arrange their own
        }
        $per = (float) (config('booking.insurance_per_traveler')[$currency] ?? 0);

        return round($per * $travelers, 2);
    }

    /**
     * The checks every booking must pass (open tour and departure, date, cut-off, group size, seats).
     *
     * @return ?int  seats left (null = unlimited)
     *
     * @throws \DomainException
     */
    private function assertBookable(Tour $tour, TourDeparture $departure, int $travelers, bool $ignoreCutoff): ?int
    {
        $max = (int) config('booking.max_travelers', 10);

        if ($tour->status !== 'published') {
            throw new \DomainException('This tour is not open for booking.');
        }
        if ((int) $departure->tour_id !== (int) $tour->id) {
            throw new \DomainException('That departure does not belong to this tour.');
        }
        if ($departure->status !== 'open') {
            throw new \DomainException('Sales for this departure are closed.');
        }
        if (! $departure->departs_on || $departure->departs_on->lte(now()->startOfDay())) {
            throw new \DomainException('This departure date has passed or is today. Choose a later departure.');
        }
        if (! $ignoreCutoff && $departure->departs_on->lt($this->earliestBookableDate($tour))) {
            $days = $this->cutoffDays($tour);
            throw new \DomainException('Booking for this departure closed ' . $days . ' ' . ($days === 1 ? 'day' : 'days') . ' before it leaves. Choose a later departure.');
        }
        if ($travelers < 1 || $travelers > $max) {
            throw new \DomainException('A booking can have 1 to ' . $max . ' travelers.');
        }

        $left = $this->seatsLeft($departure);
        if ($left !== null && $travelers > $left) {
            throw new \DomainException($left === 0 ? 'This departure is full.' : 'Only ' . $left . ' ' . ($left === 1 ? 'seat is' : 'seats are') . ' left on this departure.');
        }

        return $left;
    }

    /** @throws \DomainException */
    public function quote(Tour $tour, TourDeparture $departure, int $travelers, bool $insurance, bool $ignoreCutoff = false): BookingQuote
    {
        $left = $this->assertBookable($tour, $departure, $travelers, $ignoreCutoff);

        $unit = $this->unitPrice($tour, $departure);
        if ($unit <= 0) {
            throw new \DomainException('This tour has no price set yet.');
        }
        $currency = (string) $tour->currency;
        $subtotal = round($unit * $travelers, 2);
        $insuranceAmount = $insurance ? $this->insuranceFor($currency, $travelers) : 0.0;

        return new BookingQuote($currency, $unit, $travelers, $subtotal, $insuranceAmount, round($subtotal + $insuranceAmount, 2), $left);
    }

    /**
     * Price a booking by package: season for the departure date, adults and children, room mode, GST and currency.
     *
     * @param  list<int>  $childAges
     *
     * @throws \DomainException
     */
    public function quotePackage(Tour $tour, TourDeparture $departure, TourPackage $package, int $adults, array $childAges, string $roomMode, string $currency, bool $insurance, bool $ignoreCutoff = false, ?string $bookingType = null, ?TourPackageTier $tier = null, ?float $groupDiscountPercent = null): BookingQuote
    {
        // The catalogue package is shared by all departures; only an old-style package that names a tour must match it.
        if (($package->tour_id ?? null) && (int) $package->tour_id !== (int) $tour->id || $package->status !== 'published') {
            throw new \DomainException('Choose one of the available packages of this tour.');
        }
        $travelers = $adults + count($childAges);
        $left = $this->assertBookable($tour, $departure, $travelers, $ignoreCutoff);

        $package->setRelation('tour', $tour);
        $b = $this->pricing()->price($package, $departure->departs_on, $adults, $childAges, $roomMode, $currency, $bookingType, $groupDiscountPercent, $tier);
        $insuranceAmount = $insurance ? $this->insuranceFor($b->currency, $travelers) : 0.0;

        return new BookingQuote(
            $b->currency, round($b->meta['first_adult_inr'] * $b->exchangeRate, 2), $travelers, $b->subtotal, $insuranceAmount,
            round($b->total + $insuranceAmount, 2), $left, $b->gstAmount, $b->toArray(),
        );
    }

    /** Booking closes this many days before the trip: the season's own number, else the package's, else the default (5). */
    public function cutoffDaysFor(TourPackage $package, ?\App\Models\TourPackageSeason $season = null): int
    {
        return max(0, (int) ($season?->booking_cutoff_days ?? $package->booking_cutoff_days ?? config('booking.cutoff_days', 5)));
    }

    /**
     * Price and check a booking made by package and travel date (no departure). The date must fall in one of the
     * package's seasons and not inside the booking cut-off. There is no seat limit.
     *
     * @param  list<int>  $childAges
     *
     * @throws \DomainException
     */
    public function quoteByDates(TourPackage $package, string $startDate, int $adults, array $childAges, string $roomMode, string $currency, bool $insurance = false, ?string $bookingType = null, ?TourPackageTier $tier = null, ?float $groupDiscountPercent = null, bool $ignoreCutoff = false): BookingQuote
    {
        if ($package->status !== 'published') {
            throw new \DomainException('This package is not open for booking.');
        }
        $start = \Illuminate\Support\Carbon::parse($startDate)->startOfDay();
        $travelers = $adults + count($childAges);
        $max = (int) config('booking.max_travelers', 10);
        if ($travelers < 1 || $travelers > $max) {
            throw new \DomainException('A booking can have 1 to ' . $max . ' travelers.');
        }
        if ($start->lte(now()->startOfDay())) {
            throw new \DomainException('This date has passed or is today. Choose a later date.');
        }
        $season = $package->seasonForDate($start->toDateString());
        if (! $season) {
            throw new \DomainException('This package is not available on ' . $start->format('d M Y') . '. Choose a date inside one of its seasons.');
        }
        $days = $this->cutoffDaysFor($package, $season);
        if (! $ignoreCutoff && $start->lt(now()->startOfDay()->addDays($days))) {
            throw new \DomainException('Booking for this date closed ' . $days . ' ' . ($days === 1 ? 'day' : 'days') . ' before the trip. Choose a later date.');
        }

        $b = $this->pricing()->price($package, $start, $adults, $childAges, $roomMode, $currency, $bookingType, $groupDiscountPercent, $tier);
        $insuranceAmount = $insurance ? $this->insuranceFor($b->currency, $travelers) : 0.0;

        return new BookingQuote(
            $b->currency, round($b->meta['first_adult_inr'] * $b->exchangeRate, 2), $travelers, $b->subtotal, $insuranceAmount,
            round($b->total + $insuranceAmount, 2), null, $b->gstAmount, $b->toArray(),
        );
    }

    /**
     * Split the traveler rows into adults and children. The lead (first row) must be an adult.
     *
     * @param  list<array<string, mixed>>  $travelers
     *
     * @return array{0: int, 1: list<int>}
     *
     * @throws \DomainException
     */
    public function guests(array $travelers): array
    {
        $adults = 0;
        $ages = [];
        foreach (array_values($travelers) as $i => $row) {
            if (($row['type'] ?? 'adult') === 'child') {
                if ($i === 0) {
                    throw new \DomainException('The first traveler must be an adult.');
                }
                if (! isset($row['age']) || $row['age'] === '' || ! is_numeric($row['age'])) {
                    throw new \DomainException('Enter the age of each child.');
                }
                $ages[] = (int) $row['age'];
            } else {
                $adults++;
            }
        }

        return [$adults, $ages];
    }

    /**
     * Create the booking and its travelers. The first traveler is the lead.
     * The departure row is locked while seats are checked, so two people booking the last seat cannot both get it.
     *
     * @param  array<string, mixed>  $data  validated with self::rules()
     *
     * @throws \DomainException
     */
    public function create(array $data, string $source, User $customer, ?User $by = null, bool $ignoreCutoff = false): Booking
    {
        if (! in_array($source, self::SOURCES, true)) {
            throw new \InvalidArgumentException('Unknown booking source.');
        }

        $booking = DB::transaction(function () use ($data, $source, $customer, $by, $ignoreCutoff) {
            $byDates = empty($data['tour_departure_id']) && ! empty($data['travel_start_date']);   // dates come from the package's seasons
            $tour = $byDates ? null : (Tour::query()->find($data['tour_id']) ?? throw new \DomainException('Choose a tour.'));
            $departure = $byDates ? null : (TourDeparture::query()->lockForUpdate()->find($data['tour_departure_id']) ?? throw new \DomainException('Choose a departure.'));

            $travelers = array_values($data['travelers']);
            $insurance = (bool) ($data['insurance_selected'] ?? false);

            $package = null;
            if ($byDates) {
                if (empty($data['tour_package_id'])) {
                    throw new \DomainException('Choose a package.');
                }
                $package = TourPackage::query()->find($data['tour_package_id']) ?? throw new \DomainException('Choose a package.');
                [$adults, $ages] = $this->guests($travelers);
                $quote = $this->quoteByDates($package, (string) $data['travel_start_date'], $adults, $ages, (string) ($data['room_mode'] ?? 'shared'),
                    (string) ($data['currency'] ?? config('pricing.default_currency', 'INR')), $insurance, $data['booking_type'] ?? null,
                    ! empty($data['tour_package_tier_id']) ? TourPackageTier::query()->find($data['tour_package_tier_id']) : null,
                    isset($data['group_discount_percent']) && $data['group_discount_percent'] !== '' ? (float) $data['group_discount_percent'] : null, $ignoreCutoff);
            } elseif (! empty($data['tour_package_id'])) {
                $package = TourPackage::query()->find($data['tour_package_id']) ?? throw new \DomainException('Choose a package.');
                [$adults, $ages] = $this->guests($travelers);
                $quote = $this->quotePackage($tour, $departure, $package, $adults, $ages, (string) ($data['room_mode'] ?? 'shared'),
                    (string) ($data['currency'] ?? config('pricing.default_currency', 'INR')), $insurance, $ignoreCutoff,
                    $data['booking_type'] ?? null, ! empty($data['tour_package_tier_id']) ? TourPackageTier::query()->find($data['tour_package_tier_id']) : null,
                    isset($data['group_discount_percent']) && $data['group_discount_percent'] !== '' ? (float) $data['group_discount_percent'] : null);
            } else {
                $quote = $this->quote($tour, $departure, count($travelers), $insurance, $ignoreCutoff);
            }

            // A promo code from the Promocode master: a fixed INR amount off the package price, taken before GST.
            // It is checked again here (never trusted from the browser) with the same maths the website quote used.
            $promoCode = null;
            $promoDiscount = 0.0;
            $subtotal = $quote->subtotal;
            $gstAmount = $quote->gstAmount;
            $total = $quote->total;
            $code = trim((string) ($data['promo_code'] ?? ''));
            if ($code !== '' && $package) {
                $p = app(\App\Services\Site\PromoCodeCheck::class)->check($code);
                if ($p['valid']) {
                    $m = \App\Services\Site\PromoCodeCheck::apply((float) $quote->subtotal, (float) ($quote->breakdown['gst_rate'] ?? 0), $p['amount'],
                        (float) ($quote->breakdown['exchange_rate'] ?? 1), (float) $quote->insuranceAmount);
                    if ($m['discount'] > 0) {
                        $promoCode = strtoupper($code);
                        $promoDiscount = $m['discount'];
                        $subtotal = $m['net'];
                        $gstAmount = $m['gst'];
                        $total = $m['total'];
                    }
                }
            }

            $booking = Booking::create([
                'reference' => Booking::generateReference(),
                'user_id' => $customer->id,
                'tour_id' => $tour?->id,
                'tour_departure_id' => $departure?->id,
                'tour_date' => $byDates ? $quote->breakdown['travel_start'] : null,
                'travelers_count' => $quote->travelers,
                'subtotal' => $subtotal,
                'promo_code' => $promoCode,
                'promo_discount' => $promoDiscount,
                'insurance_amount' => $quote->insuranceAmount,
                'total_amount' => $total,
                'currency' => $quote->currency,
                'status' => 'pending',
                'payment_status' => 'unpaid',
                'source' => $source,
                'insurance_selected' => $quote->insuranceAmount > 0,
                'created_by' => $source === 'csr' ? $by?->id : null,
                'notes' => $this->clean($data['notes'] ?? null, 2000),
            ] + ($package ? $this->pricedFields($package, $departure, $quote, $gstAmount, $promoCode, $promoDiscount) : []));

            // Priced bookings: each traveler keeps their own price (children 0), taken from the quote's lines in order.
            $queues = ['adult' => [], 'child' => []];
            foreach ($quote->breakdown['lines'] ?? [] as $line) {
                $queues[$line['type']][] = $line;
            }

            foreach ($travelers as $i => $row) {
                $kind = $package ? (($row['type'] ?? 'adult') === 'child' ? 'child' : 'adult') : null;
                $line = $kind ? array_shift($queues[$kind]) : null;
                BookingTraveler::create([
                    'booking_id' => $booking->id,
                    'is_lead' => $i === 0,
                    // this traveler's own package price (used by individual cancellation). With a promo it is scaled down by the same
                    // share, so a cancelled traveler is never refunded more than was really paid for them.
                    'price' => round(($line['price'] ?? $quote->unitPrice) * ($promoDiscount > 0 && $quote->subtotal > 0 ? $subtotal / $quote->subtotal : 1), 2),
                    'full_name' => $this->clean($row['full_name'], 140),
                    'nationality' => $this->clean($row['nationality'] ?? null, 80),
                    'date_of_birth' => $row['date_of_birth'] ?? null,
                    // The lead traveler's contact defaults to the customer's.
                    'email' => $this->clean($row['email'] ?? null, 160) ?? ($i === 0 ? $customer->email : null),
                    'phone' => $this->clean($row['phone'] ?? null, 30) ?? ($i === 0 ? $customer->phone : null),
                ] + ($line ? ['type' => $kind, 'age' => $kind === 'child' ? (int) $row['age'] : null] : []));
            }

            return $booking;
        });

        SafeAudit::log('booking.created', 'Booking ' . $booking->reference . ' created (' . $source . ')', [
            'subject_id' => $booking->id, 'subject_type' => 'Booking', 'booking_reference' => $booking->reference,
            'source' => $source, 'created_by' => $by?->id, 'customer_id' => $customer->id,
            'tour_id' => $booking->tour_id, 'departure_id' => $booking->tour_departure_id,
            'cutoff_overridden' => $ignoreCutoff && $booking->tour_id && (bool) $booking->departure?->departs_on?->lt($this->earliestBookableDate($booking->tour ?? Tour::find($booking->tour_id))),
            'travelers' => $booking->travelers_count, 'total' => (float) $booking->total_amount, 'currency' => $booking->currency,
        ]);

        return $booking;
    }

    /** The extra booking columns for a priced booking (client: dates, tier, room mode, guests, season, GST, currency, rate). */
    private function pricedFields(TourPackage $package, ?TourDeparture $departure, BookingQuote $quote, ?float $gstAmount = null, ?string $promoCode = null, float $promoDiscount = 0.0): array
    {
        $b = $quote->breakdown ?? [];

        return [
            'tour_package_id' => $package->id,
            'tour_package_tier_id' => $b['tier_id'] ?? null,
            'package_tier' => $b['tier'] ?? $package->title,
            'booking_type' => $b['booking_type'] ?? null,
            'group_discount_percent' => ($b['group_discount_percent'] ?? 0) > 0 ? $b['group_discount_percent'] : null,
            'travel_start_date' => $b['travel_start'] ?? $departure?->departs_on?->toDateString(),
            'travel_end_date' => $b['travel_end'] ?? null,
            'room_mode' => $b['room_mode'] ?? null,
            'adults_count' => $b['adults'] ?? null,
            'children_count' => $b['children'] ?? 0,
            'children_ages' => $b['children_ages'] ?? [],
            'season_name' => $b['season'] ?? null,
            'first_adult_price_inr' => $b['first_adult_inr'] ?? null,
            'price_inr' => $b['inr']['subtotal'] ?? null,
            'gst_rate' => $b['gst_rate'] ?? null,
            'gst_amount' => $gstAmount ?? $quote->gstAmount,
            'exchange_rate' => $b['exchange_rate'] ?? null,
            'exchange_rate_date' => $b['rate_date'] ?? null,
            'price_breakdown' => $promoCode ? $b + ['promo' => ['code' => $promoCode, 'discount' => $promoDiscount, 'applied_before_gst' => true]] : $b,
        ];
    }

    private function clean(?string $text, int $max): ?string
    {
        $text = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $text)));

        return $text === '' ? null : mb_substr($text, 0, $max);
    }
}

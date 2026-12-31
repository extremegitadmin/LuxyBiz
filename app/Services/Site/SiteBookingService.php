<?php

namespace App\Services\Site;

use App\Models\Booking;
use App\Models\TourPackage;
use App\Models\TourPackageTier;
use App\Services\Bookings\BookingEngine;
use App\Services\Bookings\CustomerDirectory;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/**
 * Everything the website's LuxyBackendApi needs, in the exact shapes of js/luxy-api.js.
 * One price rule: this class only asks the BookingEngine / PricingEngine and reshapes the answer.
 */
class SiteBookingService
{
    public const QUOTE_MINUTES = 30;

    public function __construct(private readonly BookingEngine $engine, private readonly PromoCodeCheck $promos)
    {
    }

    public function package(string $slug): ?TourPackage
    {
        return TourPackage::query()->where('slug', $slug)->where('status', 'published')->first();
    }

    /**
     * The site sends silver, gold or platinum (or the tier's own name or slug). The catalogue gives these keys by position
     * (1st tier = silver, 2nd = gold, 3rd = platinum), so a tier is found by name, slug, first word or position. A one-tier package needs none.
     */
    public function tier(TourPackage $package, ?string $key): ?TourPackageTier
    {
        $tiers = $package->tiers()->orderBy('sort_order')->orderBy('id')->get()->values();
        if ($tiers->count() === 1) {
            return $tiers->first();
        }
        $key = mb_strtolower(trim((string) $key));
        if ($key === '') {
            return null;
        }
        $found = $tiers->first(fn ($t) => mb_strtolower($t->name) === $key || \Illuminate\Support\Str::slug($t->name) === $key)
            ?? $tiers->first(fn ($t) => str_starts_with(mb_strtolower($t->name), $key));
        if ($found) {
            return $found;
        }
        $pos = ['silver' => 0, 'gold' => 1, 'platinum' => 2][$key] ?? null;

        return $pos === null ? null : $tiers->get($pos);
    }

    /** @return array{cutoffDays: int, unavailableDates: list<string>, seasons: list<array<string, mixed>>} */
    public function rules(TourPackage $package): array
    {
        $seasons = $package->seasons()->orderBy('start_date')->get()->map(fn ($s) => [
            'name' => $s->name, 'start' => $s->start_date->toDateString(), 'end' => $s->end_date->toDateString(),
            'cutoffDays' => $this->engine->cutoffDaysFor($package, $s),
        ])->all();

        return [
            'cutoffDays' => $this->engine->cutoffDaysFor($package),
            'unavailableDates' => [],   // no blackout dates yet: dates outside the seasons are refused by the quote
            'seasons' => $seasons,
        ];
    }

    /**
     * @param  array<string, mixed>  $in  the website's quoteBooking request
     *
     * @return array<string, mixed>
     */
    public function quote(array $in): array
    {
        $package = $this->package((string) ($in['packageId'] ?? ''));
        $currency = strtoupper((string) ($in['currency'] ?? config('pricing.default_currency', 'INR')));
        $t = $in['travellers'] ?? [];
        $adults = (int) ($t['adults'] ?? 1);
        $ages = array_map('intval', array_values((array) ($t['childAges'] ?? [])));
        $children = (int) ($t['children'] ?? count($ages));
        $promoCode = trim((string) ($in['promoCode'] ?? ''));
        $room = ($t['accommodationMode'] ?? 'shared') === 'private' ? 'private' : 'shared';
        $type = $t['travellerType'] ?? null;
        $type = in_array($type, ['single', 'couple', 'family', 'group'], true) ? $type : null;

        $empty = fn (string $why, ?int $cutoff = null) => [
            'quoteId' => null, 'available' => false, 'unavailableReason' => $why, 'cutoffDays' => $cutoff ?? (int) config('booking.cutoff_days', 5),
            'pricing' => ['currency' => $currency, 'packageSubtotal' => 0, 'gstPercent' => 0, 'gstAmount' => 0, 'total' => 0],
            'accommodation' => ['mode' => $room, 'rooms' => 0, 'label' => ''],
        ];

        if (! $package) {
            return $empty('This package is not available.');
        }
        $cutoff = $this->engine->cutoffDaysFor($package);
        $tier = $this->tier($package, $in['tier'] ?? null);
        $noTiers = ! $package->usesTiers() && ! $package->tiers()->exists();   // wellness: one price, no tier
        if (! $tier && ! $noTiers) {
            return $empty('Choose a package tier.', $cutoff);
        }
        if ($children !== count($ages)) {
            return $empty('Enter the age of each child.', $cutoff);
        }

        try {
            $quote = $this->engine->quoteByDates($package, (string) ($in['startDate'] ?? ''), $adults, $ages, $room, $currency, false, $type, $tier);
        } catch (\DomainException $e) {
            return $empty($e->getMessage(), $cutoff);
        } catch (\Throwable $e) {
            report($e);

            return $empty('We could not price this request. Please check the details and try again.', $cutoff);
        }

        $b = $quote->breakdown;
        $season = $package->seasonForDate($b['travel_start']);
        $pricing = [
            'currency' => $quote->currency, 'packageSubtotal' => $quote->subtotal, 'gstPercent' => (float) $b['gst_rate'],
            'gstAmount' => $quote->gstAmount, 'total' => $quote->total,
        ];

        $out = [
            'available' => true, 'cutoffDays' => $this->engine->cutoffDaysFor($package, $season),
            'season' => $season?->name,
            'package' => ['name' => $package->title, 'days' => (int) $package->days, 'nights' => (int) $package->nights],
            'dates' => ['start' => $b['travel_start'], 'end' => $b['travel_end']],
            'bookingType' => $b['booking_type'],
            'breakdown' => array_map(fn ($l) => ['label' => $l['label'], 'amount' => $l['price']], $b['lines']),
            'notes' => array_values(array_filter([(string) config('pricing.airfare_note'), $b['hotel_charges_note'] ? 'Children under 6 travel free; hotel charges may apply.' : null])),
            'accommodation' => ['mode' => $room, 'rooms' => $this->rooms($adults, $children), 'label' => $this->roomLabel($adults, $children)],
        ];

        $promo = null;
        if ($promoCode !== '') {
            $p = $this->promos->check($promoCode);
            $promo = ['code' => strtoupper($promoCode), 'valid' => $p['valid'], 'message' => $p['message']];
            if ($p['valid']) {
                // A fixed INR amount comes off the package price before GST, so GST is charged on what the customer really pays.
                $m = PromoCodeCheck::apply($quote->subtotal, (float) $b['gst_rate'], $p['amount'], (float) ($b['exchange_rate'] ?? 1), $quote->insuranceAmount);
                if ($m['discount'] > 0) {
                    $pricing += ['originalTotal' => $quote->total, 'discountAmount' => $m['discount'], 'discountType' => 'fixed', 'promoCode' => strtoupper($promoCode)];
                    $pricing['gstAmount'] = $m['gst'];
                    $pricing['total'] = $m['total'];     // packageSubtotal stays the list price; the discount is its own line
                }
            }
        }
        $out['pricing'] = $pricing;
        if ($promo) {
            $out['promo'] = $promo;
        }

        // quoteId: sealed (tamper-proof) copy of what was priced, valid for 30 minutes. Submit prices it again from this.
        $out['quoteId'] = Crypt::encryptString(json_encode([
            'p' => $package->id, 't' => $tier?->id, 's' => $b['travel_start'], 'a' => $adults, 'c' => $ages, 'r' => $room, 'cur' => $quote->currency,
            'ty' => $type, 'promo' => $pricing['promoCode'] ?? null, 'total' => $pricing['total'], 'exp' => now()->addMinutes(self::QUOTE_MINUTES)->timestamp,
        ]));

        return $out;
    }

    /**
     * @param  array<string, mixed>  $in  the website's submitBookingRequest
     *
     * @return array{accepted: bool, bookingId?: string, reason?: string, message?: string}
     */
    public function submit(array $in, ?\App\Models\User $signedIn = null): array
    {
        try {
            $q = json_decode(Crypt::decryptString((string) ($in['quoteId'] ?? '')), true, 512, JSON_THROW_ON_ERROR);
        } catch (\Throwable) {
            return ['accepted' => false, 'reason' => 'quote_invalid', 'message' => 'Your quote could not be verified. Please get a new price.'];
        }
        if (($q['exp'] ?? 0) < now()->timestamp) {
            return ['accepted' => false, 'reason' => 'quote_expired', 'message' => 'Your quote has expired. Please get a new price.'];
        }
        $package = TourPackage::query()->find($q['p']);
        $tier = ! empty($q['t']) ? $package?->tiers()->find($q['t']) : null;
        if (! $package || (! $tier && ! empty($q['t']))) {
            return ['accepted' => false, 'reason' => 'quote_invalid', 'message' => 'This package is no longer available.'];
        }

        // Price again now (rates, GST and season can have changed). A different total is not accepted silently.
        $again = $this->quote([
            'packageId' => $package->slug, 'tier' => $tier?->name ?? '', 'startDate' => $q['s'], 'currency' => $q['cur'], 'promoCode' => $q['promo'] ?? '',
            'travellers' => ['adults' => $q['a'], 'children' => count($q['c']), 'childAges' => $q['c'], 'accommodationMode' => $q['r'], 'travellerType' => $q['ty']],
        ]);
        if (! $again['available']) {
            return ['accepted' => false, 'reason' => 'unavailable', 'message' => $again['unavailableReason']];
        }
        if (abs($again['pricing']['total'] - (float) $q['total']) > 0.009) {
            return ['accepted' => false, 'reason' => 'price_changed', 'message' => 'The price has changed. Please review the new total.', 'newTotal' => $again['pricing']['total']];
        }

        $contact = (array) ($in['contact'] ?? []);
        $details = array_values((array) ($in['travellers']['details'] ?? []));
        // The quote decides the headcount and the child ages (they set the price); the form only supplies names.
        $rows = $this->rowsFor($q, $details, $contact);

        // Health & intake: the ticked master entries (only ids that exist in the master count) and the free-text message.
        // Both are restricted data: they are saved on their own (not in the plain booking notes) and read on the Health and intake page.
        $healthItems = empty($in['healthIssues']) ? collect() : \App\Models\HealthIntakeItem::query()->whereIn('id', array_map('intval', (array) $in['healthIssues']))->ordered()->get(['id', 'name']);
        $healthMessage = trim((string) ($in['healthIntake'] ?? ''));

        $notes = trim(implode("\n", array_filter([
            ! empty($in['notes']) ? 'Customer notes: ' . $in['notes'] : null,
        ])));

        try {
            $booking = DB::transaction(function () use ($package, $tier, $q, $rows, $contact, $notes, $signedIn, $healthItems, $healthMessage) {
                // A signed-in customer owns the booking; a guest is matched (or created) by email.
                $customer = $signedIn ?? app(CustomerDirectory::class)->findOrCreate(
                    (string) ($contact['name'] ?? ''), (string) ($contact['email'] ?? ''), $contact['phone'] ?? null, null,
                )[0];

                $created = $this->engine->create([
                    'tour_package_id' => $package->id, 'tour_package_tier_id' => $tier?->id, 'travel_start_date' => $q['s'], 'currency' => $q['cur'],
                    'room_mode' => $q['r'], 'booking_type' => $q['ty'], 'travelers' => $rows, 'notes' => $notes ?: null,
                    'promo_code' => $q['promo'] ?? null,
                ], 'web', $customer);

                // The message goes on the lead traveller's health notes (stored encrypted); the ticked entries go in their own table.
                if ($healthMessage !== '') {
                    ($created->travelers()->where('is_lead', true)->first() ?? $created->travelers()->orderBy('id')->first())?->update(['health_notes' => $healthMessage]);
                }
                foreach ($healthItems as $item) {
                    $created->healthItems()->create(['health_intake_item_id' => $item->id, 'name' => $item->name]);
                }

                return $created;
            });
        } catch (\DomainException $e) {
            return ['accepted' => false, 'reason' => 'rejected', 'message' => $e->getMessage()];
        }

        app(SiteMailer::class)->bookingReceived($booking);   // never throws

        return ['accepted' => true, 'bookingId' => $booking->reference, 'total' => (float) $booking->total_amount, 'currency' => $booking->currency];
    }

    /**
     * Start the online payment for a website booking. Returns the hosted payment page link, or says plainly why not.
     * The payment is confirmed only by the provider's webhook (never by this call or the return page).
     *
     * @return array{ok: bool, url?: string, message?: string}
     */
    public function pay(Booking $booking): array
    {
        try {
            $balance = \App\Services\Payments\PaymentSessionService::balanceDue($booking);
            if ($balance <= 0) {
                return ['ok' => false, 'message' => 'This booking is already paid.'];
            }
            $r = app(\App\Services\Payments\PaymentSessionService::class)->start($booking, $balance, null, 'online');

            return ['ok' => true, 'url' => $r['url']];
        } catch (\App\Services\Payments\GatewayException $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        } catch (\Throwable $e) {
            report($e);

            return ['ok' => false, 'message' => 'Online payment is not available right now. Our team will send you a payment link.'];
        }
    }

    /**
     * The signed-in customer's bookings, shaped for the dashboard (js/luxy-live-api.js turns them into the portal's view objects).
     *
     * @return list<array<string, mixed>>
     */
    public function mine(\App\Models\User $user): array
    {
        return Booking::query()->where('user_id', $user->id)->with(['travelers', 'tourPackage', 'tour'])->latest('id')->limit(100)->get()
            ->map(function (Booking $b) {
                $d = $this->details($b);
                $pending = \App\Models\CancellationRequest::query()->where('booking_id', $b->id)->latest('id')->first();

                return $d + [
                    'tourSlug' => $b->tourPackage?->slug,
                    'created' => $b->created_at?->toIso8601String(),
                    'cancellation' => $pending ? ['status' => $pending->status, 'requested' => $pending->created_at?->toIso8601String()] : null,
                ];
            })->all();
    }

    /** Traveller rows for the engine: lead first (an adult), then the other adults, then the children with the quoted ages. */
    private function rowsFor(array $q, array $details, array $contact): array
    {
        $adults = array_values(array_filter($details, fn ($d) => ($d['type'] ?? 'adult') !== 'child'));
        $kids = array_values(array_filter($details, fn ($d) => ($d['type'] ?? 'adult') === 'child'));
        $rows = [];
        for ($i = 0; $i < (int) $q['a']; $i++) {
            $name = trim((string) ($adults[$i]['name'] ?? ($i === 0 ? ($contact['name'] ?? '') : '')));
            $rows[] = ['full_name' => $name !== '' ? $name : 'Adult ' . ($i + 1), 'type' => 'adult']
                + ($i === 0 ? ['email' => $contact['email'] ?? null, 'phone' => $contact['phone'] ?? null] : []);
        }
        foreach ($q['c'] as $i => $age) {
            $name = trim((string) ($kids[$i]['name'] ?? ''));
            $rows[] = ['full_name' => $name !== '' ? $name : 'Child ' . ($i + 1), 'type' => 'child', 'age' => $age];
        }

        return $rows;
    }

    /** Whoever knows the reference and the lead's email may look at a booking (the answer is the same for "no such booking" and "wrong email"). */
    public function find(string $reference, string $email): ?Booking
    {
        $b = Booking::query()->where('reference', trim($reference))->with(['user', 'travelers', 'tourPackage', 'tour'])->first();
        if (! $b) {
            return null;
        }
        $lead = mb_strtolower((string) ($b->leadTraveler?->email ?: $b->user?->email));
        $userMail = mb_strtolower((string) $b->user?->email);
        $given = mb_strtolower(trim($email));

        return $given !== '' && ($given === $lead || $given === $userMail) ? $b : null;
    }

    /** @return array<string, mixed> */
    public function details(Booking $b): array
    {
        $pb = (array) $b->price_breakdown;
        $adults = (int) ($b->adults_count ?? $b->travelers->where('type', 'adult')->count());
        $children = (int) $b->children_count;
        $start = $b->startsOn();

        return [
            'reference' => $b->reference,
            'package' => ['name' => $b->displayTitle(), 'days' => (int) ($b->tourPackage?->days ?? 0), 'nights' => (int) ($b->tourPackage?->nights ?? 0)],
            'tierName' => $b->package_tier,
            'dates' => ['start' => $start?->toDateString(), 'end' => $b->travel_end_date ? Carbon::parse($b->travel_end_date)->toDateString() : null],
            'bookingStatus' => $b->statusLabel(),
            'bookingStatusCode' => $b->status,
            'travellers' => [
                'adults' => $adults, 'children' => $children,
                'details' => $b->travelers->map(fn ($t) => ['type' => $t->type ?? 'adult', 'name' => $t->full_name, 'age' => $t->age ?? null])->values()->all(),
            ],
            'accommodation' => ['label' => $this->roomLabel($adults, $children), 'rooms' => $this->rooms($adults, $children)],
            'season' => ['name' => $b->season_name],
            'pricing' => [
                'currency' => $b->currency, 'packageSubtotal' => (float) $b->subtotal, 'gstPercent' => (float) $b->gst_rate,
                'gstAmount' => (float) $b->gst_amount, 'total' => (float) $b->total_amount,
            ],
            'payment' => ['method' => 'Razorpay', 'status' => $b->payment_status],
        ];
    }

    private function rooms(int $adults, int $children): int
    {
        return max(1, (int) ceil(($adults + $children) / 2));
    }

    private function roomLabel(int $adults, int $children): string
    {
        $r = $this->rooms($adults, $children);

        return $r . ($r === 1 ? ' room' : ' rooms');
    }
}

<?php

namespace App\Services\Cancellations;

use App\Models\Booking;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Refund calculation (Day 15). Pure arithmetic on a booking and the saved rules (CancellationPolicy). It saves nothing
 * and calls no gateway: the cancellation screens (Days 16 to 20) show the result, a person may override it with a reason (Day 18).
 *
 * How the amount is worked out (all in whole cents, so there is no rounding drift):
 *   1. days   = whole days from the cancellation date to the departure date.
 *   2. percent = the tier for those days (after departure it is 0%).
 *   3. base   = what the rules say is refundable: tour price only, or the booking total; insurance counts only if refundable.
 *   4. entitlement = (base - fixed cancellation fee) x percent        <- what the customer is entitled to get back in total
 *   5. retained    = booking total - entitlement                      <- what LuxyBiz keeps of the price
 *   6. refund      = paid - retained, never below 0 and never more than paid
 * "paid" is what the customer has paid and not yet been refunded. So someone who only paid a deposit that is smaller than
 * what LuxyBiz keeps gets 0 (and the screen says so), and someone who paid in full gets exactly the entitlement.
 *
 * Travel credit instead of a refund = refund x credit percent, valid for the saved number of months.
 */
class RefundCalculator
{
    public function calculate(
        Booking $booking,
        ?CarbonInterface $cancelledOn = null,
        ?CancellationPolicy $policy = null,
        ?CarbonInterface $departsOn = null,
    ): RefundCalculation {
        $policy ??= CancellationPolicy::current();
        $cancelled = CarbonImmutable::instance($cancelledOn ?? now());   // the exact moment the request is made

        $departsOn ??= $booking->departure?->departs_on;
        $departs = $departsOn ? CarbonImmutable::instance($departsOn)->startOfDay() : null;

        $notes = [];
        $warnings = [];

        // 1 and 2: days and percent
        $days = null;
        $percent = 0;
        if ($departs === null) {
            $warnings[] = 'This booking has no departure date, so the refund percent cannot be worked out. Set it by hand with an override.';
        } else {
            [$hours, $exactDays] = $this->leadTime($cancelled, $departs);
            $days = $hours < 0 ? -1 : intdiv((int) floor($hours), 24);   // whole days, for display
            $percent = $policy->percentFor($exactDays);
            $notes[] = $hours < 0
                ? 'The departure has already started, so the refund is 0%.'
                : 'Cancelled ' . $this->leadText($hours) . " before departure: $percent% refund.";
        }

        // 3: base
        $totalC = $this->cents($booking->total_amount);
        $subtotalC = $this->cents($booking->subtotal);
        $insuranceC = $this->cents($booking->insurance_amount);

        $baseC = $policy->base === 'tour_price'
            ? $subtotalC + ($policy->insuranceRefundable ? $insuranceC : 0)
            : $totalC - ($policy->insuranceRefundable ? 0 : $insuranceC);
        $baseC = max(0, min($baseC, $totalC));

        if ($insuranceC > 0 && ! $policy->insuranceRefundable) {
            $notes[] = 'Travel insurance (' . $this->money($insuranceC, $booking->currency) . ') is not refundable.';
        }
        if ($policy->base === 'tour_price') {
            $notes[] = 'The refund is worked out on the tour price only.';
        }

        // 4: entitlement
        $feeC = min($this->cents($policy->fixedFee), $baseC);
        if ($feeC > 0) {
            $notes[] = 'A fixed cancellation fee of ' . $this->money($feeC, $booking->currency) . ' is taken first.';
        }
        $entitlementC = $this->percentOf($baseC - $feeC, $percent);

        // 5 and 6: against what was really paid
        $paidC = max(0, $this->cents($booking->paidAmount()));
        $retainedC = max(0, $totalC - $entitlementC);
        $refundC = max(0, min($paidC, $paidC - $retainedC));

        if ($paidC === 0) {
            $notes[] = 'Nothing has been paid on this booking, so there is nothing to refund.';
        } elseif ($refundC === 0 && $entitlementC > 0) {
            $notes[] = 'The amount paid is not more than what LuxyBiz keeps under the rules, so the refund is 0.';
        } elseif ($paidC < $totalC && $refundC > 0) {
            $notes[] = 'The booking was only partly paid, so the refund is worked out on the amount actually paid.';
        }

        // Things a person must look at
        if (! $policy->confirmed) {
            $warnings[] = 'The cancellation rules are still placeholders and are not confirmed by LuxyBiz.';
        }
        if (in_array($booking->status, ['cancelled', 'completed'], true)) {
            $warnings[] = 'This booking is already ' . $booking->status . '.';
        }
        if ($paidC > $totalC) {
            $warnings[] = 'More was paid than the booking total. Check the payments before refunding.';
        }
        if ($booking->payments()->where('type', 'charge')->where('status', 'pending')->exists()) {
            $warnings[] = 'A payment on this booking is still pending. The refund is worked out on money already received.';
        }

        $credit = $this->percentOf($refundC, $policy->creditPercent);

        return new RefundCalculation(
            currency: strtoupper((string) $booking->currency),
            daysBefore: $days,
            percent: $percent,
            total: $totalC / 100,
            refundableBase: $baseC / 100,
            fixedFee: $feeC / 100,
            entitlement: $entitlementC / 100,
            paid: $paidC / 100,
            retained: $retainedC / 100,
            refund: $refundC / 100,
            credit: $credit / 100,
            creditValidUntil: $credit > 0 ? $cancelled->addMonthsNoOverflow($policy->creditMonths) : null,
            needsReview: $warnings !== [],
            policyConfirmed: $policy->confirmed,
            notes: $notes,
            warnings: $warnings,
            tiers: $policy->describeTiers(),
        );
    }

    /**
     * Individual cancellation: the refund for SOME travelers of a booking. Same rules and percent as the whole booking,
     * but on the cancelled travelers' own package prices ("calculated per traveler on their individual package price").
     *
     *   share        = the cancelled travelers' package prices (+ their share of insurance only if insurance is refundable)
     *   entitlement  = (package share - fixed fee) x percent  (+ insurance share x percent when refundable)
     *   owed after   = booking total - entitlement + single-room charge   <- what the customer still owes the booking
     *   refund       = paid - owed after, never below 0 and never more than the entitlement
     * The single-room charge is the optional amount for the guest left alone in a twin room.
     *
     * @param  \Illuminate\Support\Collection<int, \App\Models\BookingTraveler>  $travelers  the travelers who cancel
     */
    public function calculateForTravelers(
        Booking $booking,
        \Illuminate\Support\Collection $travelers,
        float $singleSupplement = 0.0,
        ?CarbonInterface $cancelledOn = null,
        ?CancellationPolicy $policy = null,
    ): RefundCalculation {
        $policy ??= CancellationPolicy::current();
        $cancelled = CarbonImmutable::instance($cancelledOn ?? now());
        $departs = $booking->departure?->departs_on ? CarbonImmutable::instance($booking->departure->departs_on)->startOfDay() : null;

        $notes = [];
        $warnings = [];
        $days = null;
        $percent = 0;
        if ($departs === null) {
            $warnings[] = 'This booking has no departure date, so the refund percent cannot be worked out. Set it by hand with an override.';
        } else {
            [$hours, $exactDays] = $this->leadTime($cancelled, $departs);
            $days = $hours < 0 ? -1 : intdiv((int) floor($hours), 24);
            $percent = $policy->percentFor($exactDays);
            $notes[] = $hours < 0
                ? 'The departure has already started, so the refund is 0%.'
                : 'Cancelled ' . $this->leadText($hours) . " before departure: $percent% refund.";
        }

        $count = $travelers->count();
        $activeCount = max(1, (int) $booking->travelers_count);
        $names = $travelers->map(fn ($t) => $t->full_name . ' (' . $this->money($this->cents($booking->priceOf($t)), $booking->currency) . ')')->implode(', ');
        $notes[] = "Individual cancellation: $count of $activeCount traveler" . ($activeCount === 1 ? '' : 's') . " - $names. The others continue.";

        $packageShareC = (int) $travelers->sum(fn ($t) => $this->cents($booking->priceOf($t)));
        $packageShareC = min($packageShareC, $this->cents($booking->subtotal));
        $insuranceC = $this->cents($booking->insurance_amount);
        $insuranceShareC = $policy->insuranceRefundable ? intdiv($insuranceC * $count + intdiv($activeCount, 2), $activeCount) : 0;
        if ($insuranceC > 0 && ! $policy->insuranceRefundable) {
            $notes[] = 'Travel insurance is not refundable, so the cancelled travelers\' insurance stays on the booking.';
        }

        $feeC = min($this->cents($policy->fixedFee), $packageShareC);
        if ($feeC > 0) {
            $notes[] = 'A fixed cancellation fee of ' . $this->money($feeC, $booking->currency) . ' is taken first.';
        }
        $entPackageC = $this->percentOf($packageShareC - $feeC, $percent);
        $entInsuranceC = $this->percentOf($insuranceShareC, $percent);
        $entitlementC = $entPackageC + $entInsuranceC;
        $baseC = $packageShareC + $insuranceShareC;

        $supplementC = max(0, $this->cents($singleSupplement));
        if ($supplementC > 0) {
            $notes[] = 'Single-room charge of ' . $this->money($supplementC, $booking->currency) . ' for the guest left alone in the room is taken from the refund.';
        }

        $totalC = $this->cents($booking->total_amount);
        $paidC = max(0, $this->cents($booking->paidAmount()));
        $owedAfterC = max(0, $totalC - $entitlementC + $supplementC);
        $refundC = max(0, min($entitlementC, $paidC - $owedAfterC));
        $retainedC = max(0, $baseC - $entitlementC);

        if ($paidC === 0) {
            $notes[] = 'Nothing has been paid on this booking, so there is nothing to refund.';
        } elseif ($refundC === 0 && $entitlementC > 0) {
            $notes[] = 'The amount paid is not more than what the booking still owes after this cancellation, so the refund is 0.';
        } elseif ($refundC < $entitlementC) {
            $notes[] = 'The booking was only partly paid, so the refund is less than the full entitlement.';
        }

        if (! $policy->confirmed) {
            $warnings[] = 'The cancellation rules are still placeholders and are not confirmed by LuxyBiz.';
        }
        if ($paidC > $totalC) {
            $warnings[] = 'More was paid than the booking total. Check the payments before refunding.';
        }
        if ($booking->payments()->where('type', 'charge')->where('status', 'pending')->exists()) {
            $warnings[] = 'A payment on this booking is still pending. The refund is worked out on money already received.';
        }
        if ($travelers->contains(fn ($t) => $t->is_lead)) {
            $notes[] = 'The lead traveler is cancelling, so the first traveler still going becomes the lead.';
        }

        return new RefundCalculation(
            currency: strtoupper((string) $booking->currency),
            daysBefore: $days,
            percent: $percent,
            total: $totalC / 100,
            refundableBase: $baseC / 100,
            fixedFee: $feeC / 100,
            entitlement: $entitlementC / 100,
            paid: $paidC / 100,
            retained: $retainedC / 100,
            refund: $refundC / 100,
            credit: 0.0,
            creditValidUntil: null,
            needsReview: $warnings !== [],
            policyConfirmed: $policy->confirmed,
            notes: $notes,
            warnings: $warnings,
            tiers: $policy->describeTiers(),
            partial: [
                'traveler_ids' => $travelers->pluck('id')->all(),
                'package_share' => $packageShareC / 100,
                'insurance_share' => $insuranceShareC / 100,
                'entitlement_package' => $entPackageC / 100,
                'entitlement_insurance' => $entInsuranceC / 100,
                'single_supplement' => $supplementC / 100,
            ],
        );
    }

    /**
     * Time between the cancellation and the start of the tour, measured from the exact moment of the request to the
     * departure date at the tour start time (config booking.tour_start_time, default 09:00).
     *
     * @return array{0: float, 1: float}  [hours, days as a fraction]; negative once the tour has started
     */
    private function leadTime(CarbonImmutable $cancelledAt, CarbonImmutable $departureDate): array
    {
        $start = $departureDate->setTimeFromTimeString((string) config('booking.tour_start_time', '09:00'));
        $hours = ($start->getTimestamp() - $cancelledAt->getTimestamp()) / 3600;

        return [$hours, $hours / 24];
    }

    /** "2 days 5 hours" or "47 hours" for the notes. */
    private function leadText(float $hours): string
    {
        $h = (int) floor($hours);
        if ($h < 48) {
            return $h . ' hour' . ($h === 1 ? '' : 's');
        }
        $d = intdiv($h, 24);
        $r = $h % 24;

        return $d . ' day' . ($d === 1 ? '' : 's') . ($r > 0 ? ' ' . $r . ' hour' . ($r === 1 ? '' : 's') : '');
    }

    private function cents(mixed $amount): int
    {
        return (int) round(((float) $amount) * 100);
    }

    /** Whole cents x percent, rounded half up. */
    private function percentOf(int $cents, int $percent): int
    {
        return intdiv(max(0, $cents) * $percent + 50, 100);
    }

    private function money(int $cents, string $currency): string
    {
        return number_format($cents / 100, 2) . ' ' . strtoupper($currency);
    }
}

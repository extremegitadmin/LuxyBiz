<?php

namespace App\Services\Cancellations;

use App\Models\Booking;
use App\Models\BookingTraveler;
use App\Models\CancellationRequest;
use App\Models\User;
use App\Support\SafeAudit;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Individual cancellation: some travelers leave a booking and the rest continue.
 *
 * open()   opens a request of scope "travelers". The booking keeps its status (the others are still going).
 *          The refund is worked out per traveler on each one's own package price (RefundCalculator::calculateForTravelers).
 * apply()  runs when the request is APPROVED: the travelers are marked cancelled, their seats are released, and the booking
 *          is reduced by what the customer is entitled to get back (so the booking total matches what is still owed).
 * Rule failures throw a DomainException whose message is safe to show to staff.
 */
class TravelerCancellationService
{
    public function __construct(private readonly RefundCalculator $calculator)
    {
    }

    /**
     * @param  list<int>  $travelerIds
     * @param  float  $singleSupplement  optional charge to the guest left alone in a room (the client says it "may apply")
     */
    public function open(Booking $booking, array $travelerIds, ?User $by = null, ?string $reason = null, float $singleSupplement = 0.0, string $source = 'staff', ?CarbonInterface $on = null, bool $singleRoomFlag = false): CancellationRequest
    {
        $travelerIds = array_values(array_unique(array_map('intval', $travelerIds)));
        if ($travelerIds === []) {
            throw new \DomainException('Choose at least one traveler to cancel.');
        }
        if ($singleSupplement < 0) {
            throw new \DomainException('The single-room charge cannot be negative.');
        }

        return DB::transaction(function () use ($booking, $travelerIds, $by, $reason, $singleSupplement, $source, $on, $singleRoomFlag) {
            $booking = Booking::query()->lockForUpdate()->findOrFail($booking->id);

            if (in_array($booking->status, ['cancelled', 'completed', 'cancellation_requested'], true)) {
                throw new \DomainException('A ' . str_replace('_', ' ', $booking->status) . ' booking cannot have travelers cancelled.');
            }
            if (CancellationRequest::query()->where('booking_id', $booking->id)->open()->exists()) {
                throw new \DomainException('This booking already has an open cancellation request. Finish or reject it first.');
            }

            $active = $booking->travelers()->where('status', 'active')->get();
            $chosen = $active->whereIn('id', $travelerIds);
            if ($chosen->count() !== count($travelerIds)) {
                throw new \DomainException('One of the chosen travelers is not on this booking or was already cancelled.');
            }
            if ($chosen->count() >= $active->count()) {
                throw new \DomainException('That would cancel every traveler. Use "Cancel whole booking" instead.');
            }

            $on = CarbonImmutable::instance($on ?? now());
            $calc = $this->calculator->calculateForTravelers($booking, $chosen, $singleSupplement, $on);

            $request = CancellationRequest::create([
                'reference' => CancellationRequest::generateReference(),
                'booking_id' => $booking->id,
                'requested_by' => $by?->id,
                'source' => $source,
                'scope' => 'travelers',
                'single_supplement' => round($singleSupplement, 2),
                'single_room_flag' => $singleRoomFlag,
                'reason' => $reason !== null ? mb_substr(trim($reason), 0, 2000) : null,
                'requested_on' => $on->toDateString(),
                'requested_at' => $on,
                'status' => 'pending',
                'currency' => $calc->currency,
                'calculated_refund' => $calc->refund,
                'calculation' => $calc->toArray() + ['partial' => $calc->partial],
            ]);

            foreach ($chosen as $t) {
                $request->travelers()->attach($t->id, ['price' => $booking->priceOf($t)]);
            }

            SafeAudit::log('cancellation.requested', 'Individual cancellation ' . $request->reference . ' for booking ' . $booking->reference, [
                ...$request->setRelation('booking', $booking)->auditContext(),
                'travelers' => $chosen->count(), 'calculated_refund' => $calc->refund, 'source' => $source, 'requested_by' => $by?->id,
            ]);

            return $request;
        });
    }

    /** Called inside the approval transaction. Does nothing for a whole-booking request or when already applied. */
    public function apply(CancellationRequest $request): void
    {
        if (! $request->isPartial()) {
            return;
        }

        $booking = Booking::query()->lockForUpdate()->findOrFail($request->booking_id);
        $ids = $request->travelers()->pluck('booking_travelers.id')->all();
        $travelers = BookingTraveler::query()->whereIn('id', $ids)->where('status', 'active')->get();
        if ($travelers->isEmpty()) {
            return; // already applied
        }

        $p = (array) data_get($request->calculation, 'partial', []);
        $entPackage = (float) ($p['entitlement_package'] ?? 0);
        $entInsurance = (float) ($p['entitlement_insurance'] ?? 0);
        $supplement = (float) $request->single_supplement;

        foreach ($travelers as $t) {
            $t->update(['status' => 'cancelled', 'cancelled_at' => now(), 'cancellation_request_id' => $request->id, 'is_lead' => false]);
        }

        // If the lead left, the first traveler still going becomes the lead.
        if (! $booking->travelers()->where('status', 'active')->where('is_lead', true)->exists()) {
            $booking->travelers()->where('status', 'active')->orderBy('id')->first()?->update(['is_lead' => true]);
        }

        // Seats come back (departure seats count travelers_count) and the booking now owes what is left.
        $booking->update([
            'travelers_count' => max(0, (int) $booking->travelers_count - $travelers->count()),
            'subtotal' => max(0, round((float) $booking->subtotal - $entPackage + $supplement, 2)),
            'insurance_amount' => max(0, round((float) $booking->insurance_amount - $entInsurance, 2)),
            'total_amount' => max(0, round((float) $booking->total_amount - $entPackage - $entInsurance + $supplement, 2)),
        ]);

        if ($request->single_room_flag) {
            $booking->update([
                'single_room_adjustment' => true,
                'single_room_flagged_at' => now(),
                'single_room_settled_at' => null,
                'single_room_note' => mb_substr('A guest was left alone in a shared room after ' . $travelers->count() . ' traveler(s) cancelled (' . $request->reference . ').', 0, 255),
            ]);
            SafeAudit::log('booking.single_room_flagged', 'Booking ' . $booking->reference . ' flagged for a single-room price adjustment', [
                ...$request->auditContext(), 'cancellation' => $request->reference,
            ]);
        }

        SafeAudit::log('cancellation.travelers_cancelled', $travelers->count() . ' traveler(s) cancelled on booking ' . $booking->reference, [
            ...$request->setRelation('booking', $booking)->auditContext(),
            'travelers' => $travelers->count(), 'seats_released' => $travelers->count(), 'single_supplement' => $supplement,
        ]);
    }
}

<?php

namespace App\Services\Site;

use App\Models\Booking;
use App\Models\CancellationRequest;
use App\Services\Cancellations\CancellationRequestService;
use App\Services\Cancellations\RefundCalculator;
use Illuminate\Support\Facades\Crypt;

/** Cancellation quote and request for the website (getCancellationQuote / requestCancellation). Same refund rules as staff use. */
class SiteCancellationService
{
    public function __construct(private readonly RefundCalculator $calculator, private readonly CancellationRequestService $requests)
    {
    }

    /** @return array<string, mixed> */
    public function quote(Booking $b): array
    {
        $reason = null;
        if (in_array($b->status, ['cancelled', 'completed', 'rejected', 'refund_processing'], true)) {
            $reason = 'This booking is already ' . strtolower($b->statusLabel()) . '.';
        } elseif (CancellationRequest::query()->where('booking_id', $b->id)->open()->exists()) {
            $reason = 'A cancellation request is already pending review.';
        }

        $calc = $this->calculator->calculate($b);
        $refundPercent = (int) $calc->percent;

        return [
            'quoteId' => $reason ? null : Crypt::encryptString(json_encode(['b' => $b->id, 'exp' => now()->addMinutes(30)->timestamp])),
            'eligible' => $reason === null,
            'eligibilityReason' => $reason ?? '',
            'fee' => ['amount' => round(max(0.0, $calc->total - $calc->entitlement), 2), 'currency' => $calc->currency, 'percent' => 100 - $refundPercent],
            'refund' => ['amount' => round($calc->refund, 2), 'currency' => $calc->currency],
            'paymentMethod' => 'Original payment method',
            'refundStatus' => $calc->refund > 0 ? 'Refunded to your original payment method after approval' : 'No refund is due for this cancellation',
            'processingTime' => '7–10 business days after approval',
            'affectedTravellers' => $b->travelers_count . ' ' . ($b->travelers_count === 1 ? 'traveller' : 'travellers'),
            'booking' => [
                'packageName' => $b->displayTitle(),
                'startDate' => $b->startsOn()?->toDateString(),
                'endDate' => $b->travel_end_date ? \Illuminate\Support\Carbon::parse($b->travel_end_date)->toDateString() : null,
            ],
        ];
    }

    /** @return array{accepted: bool, requestId?: string, status?: string, message?: string} */
    public function request(Booking $b, string $quoteId, ?string $reason): array
    {
        try {
            $q = json_decode(Crypt::decryptString($quoteId), true, 512, JSON_THROW_ON_ERROR);
        } catch (\Throwable) {
            return ['accepted' => false, 'message' => 'The cancellation request does not match its quote.'];
        }
        if ((int) ($q['b'] ?? 0) !== (int) $b->id || ($q['exp'] ?? 0) < now()->timestamp) {
            return ['accepted' => false, 'message' => 'The cancellation quote has expired. Please check the refund again.'];
        }
        try {
            $row = $this->requests->open($b, null, $reason, 'customer');
        } catch (\DomainException $e) {
            return ['accepted' => false, 'message' => $e->getMessage()];
        }

        return ['accepted' => true, 'requestId' => $row->reference, 'status' => 'pending_review'];
    }
}

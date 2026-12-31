<?php

namespace App\Services\Bookings;

use App\Models\Booking;
use App\Models\BookingStatusLog;
use App\Models\User;
use App\Notifications\BookingStatusNotification;
use App\Support\SafeAudit;
use Illuminate\Support\Facades\Notification;

/**
 * The one door for booking status changes (client: booking request received, availability pending, supplier confirmation
 * pending, payment pending, confirmed, partially confirmed, rejected, cancelled, refund processing, completed).
 *
 *  - Staff move a booking through the steps by hand (manual()) or by confirming each arrangement (recalculate()).
 *  - Cancellation statuses (cancellation requested, refund processing, cancelled) belong to the cancellation module
 *    and are recorded here with record().
 *  - Every change is logged, and the customer gets an email for the changes that concern them.
 */
class BookingStatusService
{
    /** Statuses staff may choose by hand. */
    public const MANUAL = ['pending', 'availability_pending', 'supplier_pending', 'payment_pending', 'partially_confirmed', 'confirmed', 'rejected', 'completed'];

    /** Once a booking is here, the status no longer moves by itself or by hand. */
    public const FINAL = ['cancelled', 'refund_processing', 'completed', 'rejected'];

    /** The cancellation module emails its own decision, so these do not send a second email. */
    private const NO_EMAIL = ['cancellation_requested', 'refund_processing', 'cancelled'];

    /**
     * A staff member sets a status.
     *
     * @throws \DomainException  with a message for the screen
     */
    public function manual(Booking $booking, string $to, User $by, ?string $note = null): bool
    {
        if (! in_array($to, self::MANUAL, true)) {
            throw new \DomainException('Choose one of the steps in the list. Cancellations are handled under Cancellations.');
        }
        if (in_array($booking->status, ['cancelled', 'refund_processing', 'cancellation_requested'], true)) {
            throw new \DomainException('This booking is being cancelled. Its status is handled under Cancellations.');
        }
        if ($booking->status === 'completed' && $to !== 'completed') {
            throw new \DomainException('A completed booking cannot be moved back.');
        }
        if ($booking->status === 'rejected' && $to !== 'rejected') {
            throw new \DomainException('A rejected booking cannot be reopened. Make a new booking.');
        }
        if ($to === 'rejected' && in_array($booking->payment_status, ['paid', 'partial'], true)) {
            throw new \DomainException('This booking already has a payment. Cancel it under Cancellations so the refund is tracked.');
        }
        if ($to === 'completed') {
            $start = $booking->travel_end_date ?? $booking->travel_start_date ?? $booking->tour_date ?? $booking->departure?->departs_on;
            if ($start && \Illuminate\Support\Carbon::parse($start)->isFuture()) {
                throw new \DomainException('A booking can only be completed after the tour has ended.');
            }
        }
        if ($to === 'confirmed' && $booking->services()->where('status', '!=', 'confirmed')->exists()) {
            throw new \DomainException('Some arrangements are not confirmed yet. Confirm each one first (or remove it), or choose "Partially confirmed".');
        }

        return $this->apply($booking, $to, $by, 'staff', $note);
    }

    /**
     * Work the status out from the arrangements and the payment. Does nothing for bookings without arrangements,
     * for bookings that are cancelled, completed or rejected, or when staff have not started confirming yet.
     */
    public function recalculate(Booking $booking, ?User $by = null, string $source = 'auto'): bool
    {
        if (in_array($booking->status, [...self::FINAL, 'cancellation_requested'], true)) {
            return false;
        }

        $counts = $booking->services()->reorder()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');
        $total = (int) $counts->sum();
        if ($total === 0) {
            return false;
        }
        $confirmed = (int) ($counts['confirmed'] ?? 0);
        $unavailable = (int) ($counts['unavailable'] ?? 0);
        $pending = (int) ($counts['pending'] ?? 0);

        $to = match (true) {
            $unavailable === $total => 'rejected',
            $confirmed === $total => $booking->payment_status === 'paid' ? 'confirmed' : 'payment_pending',
            $confirmed > 0 => 'partially_confirmed',
            $unavailable > 0 && $pending > 0 => 'supplier_pending',
            default => 'supplier_pending',
        };

        if ($to === 'rejected' && in_array($booking->payment_status, ['paid', 'partial'], true)) {
            $to = 'partially_confirmed';   // money is involved: staff must decide through Cancellations, so never auto-reject
        }

        return $this->apply($booking, $to, $by, $source, null);
    }

    /** Record a change made by another module (cancellations), without emailing. */
    public function record(Booking $booking, string $to, ?User $by, string $source, ?string $note = null): void
    {
        $this->apply($booking, $to, $by, $source, $note);
    }

    private function apply(Booking $booking, string $to, ?User $by, string $source, ?string $note): bool
    {
        $from = $booking->status;
        if ($from === $to) {
            return false;
        }

        $booking->update(['status' => $to]);

        $log = BookingStatusLog::create([
            'booking_id' => $booking->id, 'from_status' => $from, 'to_status' => $to, 'source' => $source,
            'changed_by' => $by?->id, 'note' => $note !== null ? mb_substr(trim($note), 0, 500) : null,
        ]);

        // The cancellation module writes its own audit lines; the status log above still records its changes.
        if ($source !== 'cancellation') {
            SafeAudit::log('booking.status_changed', 'Booking ' . $booking->reference . ': ' . $from . ' to ' . $to, [
                'booking_id' => $booking->id, 'reference' => $booking->reference, 'from' => $from, 'to' => $to, 'source' => $source,
            ]);
        }

        if (! in_array($to, self::NO_EMAIL, true) && $source !== 'cancellation') {
            $this->notify($booking, $log);
        }

        return true;
    }

    /** Email the customer. Never throws: a mail problem must not undo a status change. The result is kept on the log line. */
    public function notify(Booking $booking, BookingStatusLog $log): bool
    {
        $booking->loadMissing(['user', 'leadTraveler']);
        $email = collect([$booking->user?->email, $booking->leadTraveler?->email])
            ->first(fn ($e) => is_string($e) && filter_var($e, FILTER_VALIDATE_EMAIL));

        if (! $email) {
            $log->update(['notify_error' => 'No valid email address on the booking.']);

            return false;
        }

        try {
            Notification::route('mail', [$email => $booking->user?->name ?? $booking->leadTraveler?->full_name ?? $email])
                ->notifyNow(new BookingStatusNotification($booking, $log->to_status, $log->note));
        } catch (\Throwable $e) {
            report($e);
            $log->update(['notify_error' => 'The email could not be sent.']);

            return false;
        }

        $log->update(['customer_notified_at' => now(), 'notify_error' => null]);

        return true;
    }
}

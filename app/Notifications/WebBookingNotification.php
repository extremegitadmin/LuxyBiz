<?php

namespace App\Notifications;

use App\Models\Booking;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Emails for a booking made on the website.
 *   received  - to the customer: "we have your booking" (+ the amount and how to pay if still unpaid)
 *   staff     - to the team: "new website booking"
 *   paid      - to the customer: "payment received"
 * PLACEHOLDER WORDING: the text lives in resources/views/emails/web-booking.blade.php. Replace that one view when the
 * client's final wording is ready (keep the variables).
 */
class WebBookingNotification extends Notification
{
    public const KINDS = ['received', 'staff', 'paid'];

    public function __construct(private readonly Booking $booking, private readonly string $kind, private readonly ?float $amount = null)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $b = $this->booking->loadMissing(['user', 'leadTraveler']);
        $ref = $b->reference;
        $subject = match ($this->kind) {
            'staff' => 'New website booking ' . $ref,
            'paid' => 'Payment received for booking ' . $ref,
            default => 'We have received your booking ' . $ref,
        };
        $money = fn ($n) => $b->currency . ' ' . number_format((float) $n, 2);

        return (new MailMessage)->subject($subject)->view('emails.web-booking', [
            'kind' => $this->kind,
            'name' => $b->user?->name ?? $b->leadTraveler?->full_name ?? 'there',
            'reference' => $ref,
            'tour' => $b->displayTitle(),
            'tier' => $b->package_tier,
            'start' => $b->startsOn()?->format('d M Y'),
            'travellers' => (int) $b->adults_count + (int) $b->children_count,
            'total' => $money($b->total_amount),
            'paidNow' => $this->amount !== null ? $money($this->amount) : null,
            'paymentStatus' => $b->payment_status,
            'customerEmail' => $b->user?->email,
            'customerPhone' => $b->user?->phone,
            'adminUrl' => $this->kind === 'staff' ? route('admin.bookings.show', $b) : null,
        ]);
    }
}

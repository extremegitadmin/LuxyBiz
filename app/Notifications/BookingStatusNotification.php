<?php

namespace App\Notifications;

use App\Models\Booking;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells the customer that the status of their booking changed.
 * PLACEHOLDER WORDING: the text lives in resources/views/emails/booking-status.blade.php. When the final email templates
 * are ready, replace that one view (keep the variables).
 */
class BookingStatusNotification extends Notification
{
    public function __construct(private readonly Booking $booking, private readonly string $status, private readonly ?string $note = null)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $b = $this->booking->loadMissing(['user', 'leadTraveler', 'tour']);
        $label = Booking::STATUS_LABELS[$this->status] ?? ucfirst(str_replace('_', ' ', $this->status));

        return (new MailMessage)
            ->subject('Your booking ' . $b->reference . ': ' . $label)
            ->view('emails.booking-status', [
                'name' => $b->user?->name ?? $b->leadTraveler?->full_name ?? 'there',
                'reference' => $b->reference,
                'tour' => $b->displayTitle(),
                'status' => $this->status,
                'label' => $label,
                'message' => self::messageFor($this->status),
                'note' => $this->note,
            ]);
    }

    /** One plain sentence per status. */
    public static function messageFor(string $status): string
    {
        return match ($status) {
            'pending' => 'We have received your booking request.',
            'availability_pending' => 'We are checking availability for your dates.',
            'supplier_pending' => 'We are confirming your hotel, transfers and other arrangements with our partners.',
            'payment_pending' => 'Your arrangements are confirmed. Your payment is now needed to complete the booking.',
            'partially_confirmed' => 'Some of your arrangements are confirmed and we are still working on the rest. We will tell you as soon as they are done.',
            'confirmed' => 'Your booking is confirmed. We look forward to welcoming you.',
            'rejected' => 'We are sorry, we could not arrange this trip for your dates.',
            'completed' => 'Your trip is complete. Thank you for travelling with us.',
            default => 'The status of your booking has changed.',
        };
    }
}

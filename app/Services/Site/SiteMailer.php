<?php

namespace App\Services\Site;

use App\Models\Booking;
use App\Models\Payment;
use App\Models\User;
use App\Notifications\WebBookingNotification;
use Illuminate\Support\Facades\Notification;

/**
 * Sends the website-booking emails. NEVER throws: a mail problem must not undo a booking or a payment.
 * Staff address: BOOKING_STAFF_EMAIL in .env (comma separated), else every Super Admin's email.
 */
class SiteMailer
{
    public function bookingReceived(Booking $booking): void
    {
        $booking->loadMissing(['user', 'leadTraveler']);
        $this->toCustomer($booking, new WebBookingNotification($booking, 'received'));
        $this->toStaff($booking, new WebBookingNotification($booking, 'staff'));
    }

    public function paymentReceived(Payment $payment): void
    {
        $booking = $payment->booking;
        if (! $booking) {
            return;
        }
        $booking->loadMissing(['user', 'leadTraveler']);
        $this->toCustomer($booking, new WebBookingNotification($booking, 'paid', (float) $payment->amount));
    }

    private function toCustomer(Booking $booking, WebBookingNotification $n): void
    {
        $email = collect([$booking->user?->email, $booking->leadTraveler?->email])->first(fn ($e) => is_string($e) && filter_var($e, FILTER_VALIDATE_EMAIL));
        if (! $email) {
            return;
        }
        try {
            Notification::route('mail', [$email => $booking->user?->name ?? $email])->notifyNow($n);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    private function toStaff(Booking $booking, WebBookingNotification $n): void
    {
        $list = array_filter(array_map('trim', explode(',', (string) config('booking.staff_email', ''))));
        if (! $list) {
            $list = User::query()->where('is_super', true)->where('is_active', true)->pluck('email')->all();
        }
        foreach ($list as $email) {
            if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                continue;
            }
            try {
                Notification::route('mail', $email)->notifyNow($n);
            } catch (\Throwable $e) {
                report($e);
            }
        }
    }
}

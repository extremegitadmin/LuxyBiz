<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingService;
use App\Services\Bookings\BookingStatusService;
use App\Support\SafeAudit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Booking status steps and the individual confirmation of each arrangement (hotel, taxi, houseboat, Ayurveda).
 * The status follows the arrangements automatically; staff can also set a step by hand.
 */
class BookingStatusController extends Controller
{
    public function setStatus(Request $request, Booking $booking, BookingStatusService $status): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(BookingStatusService::MANUAL)],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $changed = $status->manual($booking, $data['status'], $request->user(), $data['note'] ?? null);
        } catch (\DomainException $e) {
            return back()->withErrors(['status' => $e->getMessage()]);
        }

        return back()->with('success', $changed ? 'Status changed to "' . $booking->fresh()->statusLabel() . '".' : 'The booking already has that status.');
    }

    public function storeService(Request $request, Booking $booking, BookingStatusService $status): RedirectResponse
    {
        if (in_array($booking->status, ['cancelled', 'refund_processing', 'completed'], true)) {
            return back()->withErrors(['service' => 'Arrangements cannot be added to a ' . strtolower($booking->statusLabel()) . ' booking.']);
        }

        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(BookingService::TYPES))],
            'name' => ['required', 'string', 'max:160'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $service = $booking->services()->create(['type' => $data['type'], 'name' => trim($data['name']), 'note' => $data['note'] ?? null, 'status' => 'pending']);
        SafeAudit::log('booking.service_added', 'Arrangement added to booking ' . $booking->reference, ['booking_id' => $booking->id, 'service_id' => $service->id, 'type' => $service->type]);
        $status->recalculate($booking->fresh(), $request->user());

        return back()->with('success', 'Arrangement added.');
    }

    public function updateService(Request $request, Booking $booking, BookingService $service, BookingStatusService $status): RedirectResponse
    {
        abort_unless($service->booking_id === $booking->id, 404);

        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(BookingService::STATUSES))],
            'confirmation_ref' => ['nullable', 'string', 'max:120'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        if ($data['status'] === 'confirmed' && blank($data['confirmation_ref'] ?? null) && blank($service->confirmation_ref)) {
            return back()->withErrors(['service' => 'Enter the supplier\'s confirmation number to confirm this arrangement.']);
        }

        $service->update([
            'status' => $data['status'],
            'confirmation_ref' => $data['confirmation_ref'] ?? $service->confirmation_ref,
            'note' => $data['note'] ?? $service->note,
            'confirmed_at' => $data['status'] === 'confirmed' ? now() : null,
            'confirmed_by' => $data['status'] === 'confirmed' ? $request->user()->id : null,
        ]);

        SafeAudit::log('booking.service_updated', 'Arrangement ' . $service->type . ' on booking ' . $booking->reference . ': ' . $data['status'], [
            'booking_id' => $booking->id, 'service_id' => $service->id, 'type' => $service->type, 'status' => $data['status'],
        ]);
        $status->recalculate($booking->fresh(), $request->user());

        return back()->with('success', 'Arrangement updated.');
    }

    public function destroyService(Request $request, Booking $booking, BookingService $service, BookingStatusService $status): RedirectResponse
    {
        abort_unless($service->booking_id === $booking->id, 404);
        $service->delete();
        SafeAudit::log('booking.service_removed', 'Arrangement removed from booking ' . $booking->reference, ['booking_id' => $booking->id, 'type' => $service->type]);
        $status->recalculate($booking->fresh(), $request->user());

        return back()->with('success', 'Arrangement removed.');
    }
}

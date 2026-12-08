<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\Cancellations\CancellationRequestService;
use App\Services\Cancellations\TravelerCancellationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Staff start a cancellation from the booking page: the whole booking, or only some travelers (the rest continue).
 * This only OPENS the request. The refund is shown on the request page, where it is approved or rejected and then paid out,
 * exactly like a customer's request.
 */
class BookingCancelController extends Controller
{
    public function store(Request $request, Booking $booking, CancellationRequestService $whole, TravelerCancellationService $partial): RedirectResponse
    {
        $data = $request->validate([
            'scope' => ['required', 'in:booking,travelers'],
            'reason' => ['required', 'string', 'min:10', 'max:2000'],
            'traveler_ids' => ['required_if:scope,travelers', 'array'],
            'traveler_ids.*' => ['integer'],
            'single_supplement' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'single_room_flag' => ['nullable', 'boolean'],
        ], [
            'reason.required' => 'Write the reason for the cancellation (at least 10 characters).',
            'reason.min' => 'Write the reason for the cancellation (at least 10 characters).',
            'traveler_ids.required_if' => 'Tick the travelers who are cancelling.',
        ]);

        try {
            $cancellation = $data['scope'] === 'travelers'
                ? $partial->open($booking, $data['traveler_ids'] ?? [], $request->user(), $data['reason'], (float) ($data['single_supplement'] ?? 0), 'staff', null, $request->boolean('single_room_flag'))
                : $whole->open($booking, $request->user(), $data['reason'], 'staff');
        } catch (\DomainException $e) {
            return back()->withInput()->withErrors(['cancel' => $e->getMessage()]);
        }

        return redirect()->route('admin.cancellations.show', $cancellation)
            ->with('success', 'Cancellation ' . $cancellation->reference . ' opened. Check the refund below, then approve or reject it.');
    }

    /** Staff mark the single-room price adjustment as dealt with. */
    public function settleSingleRoom(Booking $booking): RedirectResponse
    {
        if (! $booking->single_room_adjustment) {
            return back();
        }
        $booking->update(['single_room_adjustment' => false, 'single_room_settled_at' => now()]);
        \App\Support\SafeAudit::log('booking.single_room_settled', 'Single-room adjustment settled on booking ' . $booking->reference, ['booking_id' => $booking->id, 'reference' => $booking->reference]);

        return back()->with('success', 'Single-room adjustment marked as done.');
    }
}

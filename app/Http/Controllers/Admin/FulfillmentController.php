<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Booking;
use App\Models\BookingTraveler;
use App\Support\Audit;
use Carbon\Carbon;

class FulfillmentController extends Controller
{
    public function index(Request $request)
    {
        $date = $request->filled('date')
        ? Carbon::parse($request->date)->toDateString()
        : today()->toDateString();

        // Tour dates that have bookings, for a dropdown if you want one
        $dates = Booking::query()
            ->whereDate('tour_date', '>=', today()->subDays(2))
            ->whereIn('status', ['confirmed', 'paid'])        // adjust to your statuses
            ->selectRaw('DATE(tour_date) as d, COUNT(*) as bookings_count')
            ->groupBy('d')
            ->orderBy('d')
            ->limit(60)
            ->get();

        $bookings = Booking::query()
            ->whereRaw('DATE(COALESCE(travel_start_date)) = ?', [$date])
            ->where(function ($q) {
                $q->where('status', 'confirmed')
                  ->orWhere('payment_status', 'paid');
            })
            ->where('status', '!=', 'cancelled')
            ->with([
                'travelers',
                'tourPackage:id,title,tour_code',
                'healthItems.intakeItem:id,name',
            ])
            ->orderBy('booking_date')
            ->get();

        $travelers = $bookings->flatMap->travelers;

        // "Munnar Mist (TP-001), Kovalam Escape (TP-002)"
        $tourName = $bookings->pluck('tourPackage')
            ->filter()
            ->unique('id')
            ->map(fn ($p) => $p->title . ($p->tour_code ? ' (' . $p->tour_code . ')' : ''))
            ->implode(', '); 

        return view('admin.fulfillment.index', compact('dates', 'date', 'bookings', 'travelers', 'tourName'));
    }
    
    public function updateTraveler(Request $request, BookingTraveler $traveler)
    {
        $data = $request->validate([
            'arrival_details' => ['nullable', 'string', 'max:255'],
        ]);
    
        $traveler->update([
            'arrival_details' => $data['arrival_details'] ?? null,
        ]);
    
        return back()->with('success', 'Arrival details saved for ' . $traveler->full_name . '.');
    }
}
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\TourCategory;
use App\Models\TourPackage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DepartureSummaryController extends Controller
{
    /**
     * Display bookings grouped by package and travel date.
     */
    public function index(Request $request)
    {
        $request->validate([
            'search' => 'nullable|string|max:255',
            'category_id' => 'nullable|integer',
            'travel_date' => 'nullable|date',
        ]);

        $summaries = DB::table('bookings as b')
            ->join('tour_packages as p', 'p.id', '=', 'b.tour_id')
            ->leftJoin('tour_categories as c', 'c.id', '=', 'p.tour_category_id')
            ->where('b.status', '!=', 'cancelled')
            ->when($request->filled('search'), function ($query) use ($request) {
                $query->where('p.title', 'like', '%' . $request->search . '%');
            })
            ->when($request->filled('category_id'), function ($query) use ($request) {
                $query->where('p.tour_category_id', $request->category_id);
            })
            ->when($request->filled('travel_date'), function ($query) use ($request) {
                $query->whereDate('b.travel_start_date', $request->travel_date);
            })
            ->whereNotNull('b.travel_start_date')
            ->select(
                'p.id as package_id',
                'p.title as package_title',
                'c.name as category_name',
                'b.travel_start_date',
                DB::raw('COUNT(b.id) as booking_count')
            )
            ->groupBy(
                'p.id',
                'p.title',
                'c.name',
                'b.travel_start_date'
            )
            ->orderBy('b.travel_start_date', 'desc')
            ->paginate(15)
            ->withQueryString();

        $categories = TourCategory::active()
            ->ordered()
            ->get();

        return view('admin.departures.index', compact(
            'summaries',
            'categories'
        ));
    }

    /**
     * Display bookings for a particular package and travel date.
     */
    public function bookings(Request $request, TourPackage $package)
    {
        $request->validate([
            'travel_date' => 'required|date',
        ]);

        $travelDate = $request->travel_date;

        $bookings = Booking::with([
                'package',
                'user',
                'leadTraveler',
            ])
            ->where('tour_id', $package->id)
            ->whereDate('travel_start_date', $travelDate)
            ->where('status', '!=', 'cancelled')
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.departures.bookings', compact(
            'package',
            'travelDate',
            'bookings'
        ));
    }
}

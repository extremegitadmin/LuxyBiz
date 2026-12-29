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
     * Show departure summaries grouped by package and travel date.
     * No separate departures table is required.
     */
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'category_id' => ['nullable', 'integer', 'exists:tour_categories,id'],
            'travel_date' => ['nullable', 'date'],
        ]);

        $packageId = DB::raw('COALESCE(b.tour_package_id, b.tour_id)');

        $summaries = DB::table('bookings as b')
            ->join('tour_packages as p', DB::raw('p.id'), '=', $packageId)
            ->leftJoin('tour_categories as c', 'c.id', '=', 'p.tour_category_id')
            ->whereNotIn('b.status', Booking::RELEASED_STATUSES)
            ->whereNotNull('b.travel_start_date')
            ->when(!empty($filters['search']), function ($query) use ($filters) {
                $query->where('p.title', 'like', '%' . $filters['search'] . '%');
            })
            ->when(!empty($filters['category_id']), function ($query) use ($filters) {
                $query->where('p.tour_category_id', $filters['category_id']);
            })
            ->when(!empty($filters['travel_date']), function ($query) use ($filters) {
                $query->whereDate('b.travel_start_date', $filters['travel_date']);
            })
            ->select([
                'p.id as package_id',
                'p.title as package_title',
                'c.name as category_name',
                'b.travel_start_date',
            ])
            ->selectRaw('COUNT(DISTINCT b.id) as booking_count')
            ->selectRaw('COALESCE(SUM(b.travelers_count), 0) as traveler_count')
            ->groupBy(
                'p.id',
                'p.title',
                'c.name',
                'b.travel_start_date'
            )
            ->orderBy('b.travel_start_date')
            ->paginate(15)
            ->withQueryString();

        $categories = TourCategory::active()
            ->ordered()
            ->get();

        $totalDepartures = $summaries->total();
        $totalBookings = (int) $summaries->getCollection()->sum('booking_count');
        $totalTravelers = (int) $summaries->getCollection()->sum('traveler_count');

        return view('admin.departures.index', compact(
            'summaries',
            'categories',
            'totalDepartures',
            'totalBookings',
            'totalTravelers'
        ));
    }

    /**
     * Show all bookings belonging to one package and travel date.
     */
    public function bookings(Request $request, TourPackage $package)
    {
        $filters = $request->validate([
            'travel_date' => ['required', 'date'],
            'search' => ['nullable', 'string', 'max:255'],
        ]);

        $travelDate = $filters['travel_date'];

        $bookings = Booking::query()
            ->with([
                'tourPackage',
                'package',
                'user',
                'leadTraveler',
                'travelers',
            ])
            ->where(function ($query) use ($package) {
                $query->where('tour_package_id', $package->id)
                    ->orWhere(function ($legacyQuery) use ($package) {
                        $legacyQuery->whereNull('tour_package_id')
                            ->where('tour_id', $package->id);
                    });
            })
            ->whereDate('travel_start_date', $travelDate)
            ->whereNotIn('status', Booking::RELEASED_STATUSES)
            ->when(!empty($filters['search']), function ($query) use ($filters) {
                $search = $filters['search'];

                $query->where(function ($subQuery) use ($search) {
                    $subQuery->where('reference', 'like', "%{$search}%")
                        ->orWhereHas('leadTraveler', function ($travelerQuery) use ($search) {
                            $travelerQuery->where('full_name', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%")
                                ->orWhere('phone', 'like', "%{$search}%");
                        })
                        ->orWhereHas('user', function ($userQuery) use ($search) {
                            $userQuery->where('name', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%");
                        });
                });
            })
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString();

        $totalBookings = $bookings->total();

        $totalTravelers = (int) Booking::query()
            ->where(function ($query) use ($package) {
                $query->where('tour_package_id', $package->id)
                    ->orWhere(function ($legacyQuery) use ($package) {
                        $legacyQuery->whereNull('tour_package_id')
                            ->where('tour_id', $package->id);
                    });
            })
            ->whereDate('travel_start_date', $travelDate)
            ->whereNotIn('status', Booking::RELEASED_STATUSES)
            ->sum('travelers_count');

        return view('admin.departures.bookings', compact(
            'package',
            'travelDate',
            'bookings',
            'totalBookings',
            'totalTravelers'
        ));
    }
}

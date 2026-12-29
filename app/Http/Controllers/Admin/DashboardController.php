<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\ContactEnquiry;
use App\Models\CustomizeEnquiry;
use App\Models\TourPackage;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $permissions = [
            'bookings' => $user->hasPermission('admin.bookings.view'),
            'payments' => $user->hasPermission('admin.payments.view'),
            'customers' => $user->hasPermission('admin.customers.view'),
            'packages' => $user->hasPermission('admin.tour-packages.view'),
            'departures' => $user->hasPermission('admin.departures.view'),
            'contact' => $user->hasPermission('admin.contact.enquiries'),
            'customize' => $user->hasPermission('admin.customize.enquiries'),
            'users' => $user->hasPermission('admin.users.view'),
            'roles' => $user->hasPermission('admin.roles.view'),
        ];

        $stats = [
            'bookings' => 0,
            'pending_bookings' => 0,
            'confirmed_bookings' => 0,
            'customers' => 0,
            'packages' => 0,
            'revenue' => 0,
            'contact_enquiries' => 0,
            'customize_enquiries' => 0,
            'upcoming_departures' => 0,
            'users' => 0,
        ];

        $recentBookings = collect();
        $bookingStatus = [];
        $monthlyBookings = [];
        $monthlyRevenue = [];

        // Bookings and booking analytics
        if ($permissions['bookings'] && Schema::hasTable('bookings')) {
            $stats['bookings'] = Booking::count();

            $stats['pending_bookings'] = Booking::whereIn('status', [
                'pending',
                'availability_pending',
                'supplier_pending',
                'payment_pending',
                'partially_confirmed',
                'cancellation_requested',
                'refund_processing',
            ])->count();

            $stats['confirmed_bookings'] = Booking::where('status', 'confirmed')->count();

            $statusLabels = [
                'pending' => 'Pending',
                'availability_pending' => 'Availability pending',
                'supplier_pending' => 'Supplier pending',
                'payment_pending' => 'Payment pending',
                'partially_confirmed' => 'Partially confirmed',
                'confirmed' => 'Confirmed',
                'rejected' => 'Rejected',
                'cancellation_requested' => 'Cancellation requested',
                'refund_processing' => 'Refund processing',
                'cancelled' => 'Cancelled',
                'completed' => 'Completed',
            ];

            $statusCounts = Booking::query()
                ->select('status', DB::raw('COUNT(*) as total'))
                ->groupBy('status')
                ->pluck('total', 'status');

            foreach ($statusLabels as $key => $label) {
                $total = (int) ($statusCounts[$key] ?? 0);

                if ($total > 0) {
                    $bookingStatus[] = [
                        'label' => $label,
                        'count' => $total,
                        'percentage' => $stats['bookings'] > 0
                            ? round(($total / $stats['bookings']) * 100)
                            : 0,
                    ];
                }
            }

            // Recent bookings
            $recentQuery = DB::table('bookings')
                ->leftJoin('users', 'users.id', '=', 'bookings.user_id')
                ->select([
                    'bookings.id',
                    'bookings.reference',
                    'bookings.status',
                    'bookings.total_amount',
                    'bookings.currency',
                    'bookings.booking_date',
                    'bookings.travel_start_date',
                    'users.name as customer_name',
                ])
                ->latest('bookings.booking_date');

            $recentBookings = $recentQuery->limit(6)->get();

            // Last six months' booking counts and revenue
            for ($i = 5; $i >= 0; $i--) {
                $month = Carbon::now()->startOfMonth()->subMonths($i);

                $monthQuery = Booking::query()
                    ->whereYear('booking_date', $month->year)
                    ->whereMonth('booking_date', $month->month);

                $monthlyBookings[] = [
                    'label' => $month->format('M'),
                    'count' => (clone $monthQuery)->count(),
                ];

                $revenueQuery = Booking::query()
                    ->whereYear('booking_date', $month->year)
                    ->whereMonth('booking_date', $month->month);

                if (Schema::hasColumn('bookings', 'payment_status')) {
                    $revenueQuery->where('payment_status', 'paid');
                }

                $monthlyRevenue[] = [
                    'label' => $month->format('M'),
                    'amount' => (float) $revenueQuery->sum('total_amount'),
                ];
            }
        }

        // Revenue summary
        if ($permissions['payments'] && Schema::hasTable('bookings')) {
            $revenueQuery = Booking::query();

            if (Schema::hasColumn('bookings', 'payment_status')) {
                $revenueQuery->where('payment_status', 'paid');
            }

            $stats['revenue'] = (float) $revenueQuery->sum('total_amount');
        }

        // Customer count
        if ($permissions['customers'] && Schema::hasTable('users')) {
            $customerQuery = User::query();

            if (Schema::hasColumn('users', 'is_super')) {
                $customerQuery->where('is_super', false);
            }

            if (Schema::hasColumn('users', 'role_id')) {
                $customerQuery->whereNull('role_id');
            }

            $stats['customers'] = $customerQuery->count();
        }

        // Package count
        if ($permissions['packages'] && Schema::hasTable('tour_packages')) {
            $packageQuery = TourPackage::query();

            if (Schema::hasColumn('tour_packages', 'status')) {
                $packageQuery->where('status', true);
            }

            $stats['packages'] = $packageQuery->count();
        }

        // Contact enquiries
        if ($permissions['contact'] && Schema::hasTable('contact_enquiries')) {
            $stats['contact_enquiries'] = ContactEnquiry::count();
        }

        // Customize enquiries
        if ($permissions['customize'] && Schema::hasTable('customize_enquiries')) {
            $stats['customize_enquiries'] = CustomizeEnquiry::count();
        }

        // Upcoming departures are derived from bookings, not a separate departures table.
        if (
            $permissions['departures']
            && Schema::hasTable('bookings')
            && Schema::hasColumn('bookings', 'travel_start_date')
        ) {
            $stats['upcoming_departures'] = Booking::query()
                ->whereDate('travel_start_date', '>=', today())
                ->whereNotIn('status', ['cancelled', 'rejected', 'refund_processing'])
                ->distinct('travel_start_date')
                ->count('travel_start_date');
        }

        // Staff count
        if ($permissions['users'] && Schema::hasTable('users')) {
            $staffQuery = User::query();

            if (Schema::hasColumn('users', 'role_id')) {
                $staffQuery->whereNotNull('role_id');
            }

            $stats['users'] = $staffQuery->count();
        }

        $quickLinks = [];

        if ($permissions['bookings']) {
            $quickLinks[] = [
                'title' => 'Manage Bookings',
                'description' => 'View and update customer bookings',
                'icon' => 'bi-calendar-check',
                'url' => route('admin.bookings.index'),
                'color' => 'green',
            ];
        }

        if ($permissions['packages']) {
            $quickLinks[] = [
                'title' => 'Tour Categories',
                'description' => 'Manage package categories',
                'icon' => 'bi-map',
                'url' => route('admin.tour-categories.index'),
                'color' => 'blue',
            ];
        }

        if ($permissions['departures']) {
            $quickLinks[] = [
                'title' => 'Departure Summary',
                'description' => 'View upcoming travel dates',
                'icon' => 'bi-calendar-event',
                'url' => route('admin.departures.index'),
                'color' => 'orange',
            ];
        }

        if ($permissions['payments']) {
            $quickLinks[] = [
                'title' => 'Payments',
                'description' => 'Review customer payments',
                'icon' => 'bi-wallet2',
                'url' => route('admin.payments.index'),
                'color' => 'purple',
            ];
        }

        if ($permissions['customers']) {
            $quickLinks[] = [
                'title' => 'Customers',
                'description' => 'View customer information',
                'icon' => 'bi-people',
                'url' => route('admin.customers.index'),
                'color' => 'teal',
            ];
        }

        if ($permissions['contact']) {
            $quickLinks[] = [
                'title' => 'Contact Enquiries',
                'description' => 'View website enquiries',
                'icon' => 'bi-chat-left-text',
                'url' => route('admin.contact.enquiries.index'),
                'color' => 'orange',
            ];
        }

        if ($permissions['customize']) {
            $quickLinks[] = [
                'title' => 'Customize Enquiries',
                'description' => 'Review custom trip requests',
                'icon' => 'bi-stars',
                'url' => route('admin.customize.enquiries.index'),
                'color' => 'purple',
            ];
        }

        return view('admin.dashboard', compact(
            'user',
            'permissions',
            'stats',
            'recentBookings',
            'bookingStatus',
            'monthlyBookings',
            'monthlyRevenue',
            'quickLinks'
        ));
    }
}
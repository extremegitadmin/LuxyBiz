@extends('admin.layouts.master')

@section('content')

@php
    $greeting = now()->hour < 12
        ? 'Good morning'
        : (now()->hour < 17 ? 'Good afternoon' : 'Good evening');

    $statusColors = [
        'Pending' => '#D99A35',
        'Availability pending' => '#E6B65C',
        'Supplier pending' => '#C58A37',
        'Payment pending' => '#D47D45',
        'Partially confirmed' => '#5689A8',
        'Confirmed' => '#27836B',
        'Rejected' => '#C75B5B',
        'Cancellation requested' => '#9B75B7',
        'Refund processing' => '#8C78A8',
        'Cancelled' => '#9AA3A0',
        'Completed' => '#397D66',
    ];

    $maxBookings = max(1, collect($monthlyBookings)->max('count') ?? 0);
    $maxRevenue = max(1, collect($monthlyRevenue)->max('amount') ?? 0);
@endphp

@push('css')
<style>
/* =========================================================
   LUXYBIZ DASHBOARD
   Scoped styles only. Does not affect sidebar, topbar or logo.
========================================================= */

.lux-dashboard {
    --lux-primary: #174b3d;
    --lux-dark: #10382e;
    --lux-green: #28745a;
    --lux-gold: #c59a54;
    --lux-ink: #263a32;
    --lux-muted: #849189;
    --lux-border: #e7eae3;
    --lux-surface: #ffffff;
    --lux-page: #f5f6f1;

    color: var(--lux-ink);
    padding-bottom: 30px;
}

.lux-dashboard,
.lux-dashboard * {
    box-sizing: border-box;
}

/* Page heading */

.lux-dashboard .dash-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 14px;
    margin-bottom: 22px;
}

.lux-dashboard .dash-heading h4 {
    color: var(--lux-dark);
    font-size: 25px;
    font-weight: 750;
    letter-spacing: -.7px;
    margin: 0 0 5px;
}

.lux-dashboard .dash-heading p {
    color: var(--lux-muted);
    font-size: 13px;
    margin: 0;
}

.lux-dashboard .dash-date {
    display: inline-flex;
    align-items: center;
    gap: 9px;
    padding: 10px 15px;
    border-radius: 10px;
    border: 1px solid #e4e9df;
    background: #f0f3eb;
    color: #42634f;
    font-size: 12px;
    font-weight: 650;
}

/* Welcome banner */

.lux-dashboard .welcome-panel {
    position: relative;
    overflow: hidden;
    border: 0;
    border-radius: 20px;
    background: linear-gradient(112deg, #10382e 0%, #174d3d 58%, #28664c 100%);
    color: #fff;
    box-shadow: 0 12px 30px rgba(16, 56, 46, .13);
    margin-bottom: 30px;
}

.lux-dashboard .welcome-panel::before,
.lux-dashboard .welcome-panel::after {
    content: "";
    position: absolute;
    border-radius: 50%;
    pointer-events: none;
}

.lux-dashboard .welcome-panel::before {
    width: 330px;
    height: 330px;
    right: 7%;
    top: -235px;
    border: 1px solid rgba(255,255,255,.13);
    box-shadow:
        0 0 0 35px rgba(255,255,255,.025),
        0 0 0 70px rgba(255,255,255,.02);
}

.lux-dashboard .welcome-panel::after {
    width: 210px;
    height: 210px;
    right: 18%;
    bottom: -175px;
    background: rgba(255,255,255,.035);
}

.lux-dashboard .welcome-panel .card-body {
    position: relative;
    z-index: 1;
    padding: 32px 35px;
}

.lux-dashboard .welcome-label {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    color: #d1e5d8;
    font-size: 10px;
    font-weight: 750;
    letter-spacing: 1.8px;
    text-transform: uppercase;
    margin-bottom: 13px;
}

.lux-dashboard .welcome-label::before {
    content: "";
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background: #d9bd7e;
}

.lux-dashboard .welcome-panel h3 {
    color: #fff;
    font-size: 28px;
    font-weight: 750;
    letter-spacing: -.6px;
    margin: 0 0 10px;
}

.lux-dashboard .welcome-panel p {
    color: #d3e4d9;
    font-size: 13px;
    line-height: 1.8;
    max-width: 570px;
    margin: 0;
}

.lux-dashboard .welcome-icon {
    width: 82px;
    height: 82px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 24px;
    color: #f1dfb8;
    background: rgba(255,255,255,.10);
    border: 1px solid rgba(255,255,255,.19);
    font-size: 40px;
    transform: rotate(-5deg);
}

/* Section headings */

.lux-dashboard .section-title {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
    margin: 30px 0 15px;
}

.lux-dashboard .section-title h5 {
    color: var(--lux-dark);
    font-size: 16px;
    font-weight: 750;
    letter-spacing: -.2px;
    margin: 0;
}

.lux-dashboard .section-title > span {
    color: #929b93;
    font-size: 11px;
}

/* KPI cards */

.lux-dashboard .stat-card {
    position: relative;
    height: 100%;
    overflow: hidden;
    border: 1px solid var(--lux-border);
    border-radius: 16px;
    background: #fff;
    box-shadow: 0 3px 12px rgba(33, 55, 42, .035);
    transition: transform .22s ease, box-shadow .22s ease;
}

.lux-dashboard .stat-card::before {
    content: "";
    position: absolute;
    left: 0;
    top: 0;
    bottom: 0;
    width: 4px;
    background: var(--tone);
}

.lux-dashboard .stat-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 12px 24px rgba(33, 55, 42, .09);
}

.lux-dashboard .stat-card .card-body {
    padding: 19px 19px 17px 22px;
}

.lux-dashboard .stat-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 17px;
}

.lux-dashboard .stat-icon {
    width: 45px;
    height: 45px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 13px;
    background: var(--tone-soft);
    color: var(--tone);
    font-size: 22px;
}

.lux-dashboard .stat-arrow {
    color: var(--tone);
    opacity: .55;
    font-size: 19px;
}

.lux-dashboard .stat-label {
    color: #7e8b82;
    font-size: 11px;
    font-weight: 650;
    margin-bottom: 7px;
}

.lux-dashboard .stat-value {
    color: #243d31;
    font-size: 27px;
    line-height: 1.2;
    font-weight: 800;
    letter-spacing: -.8px;
    margin: 0;
}

.lux-dashboard .stat-foot {
    color: #9aa49b;
    font-size: 10px;
    margin-top: 9px;
}

/* KPI colour accents */

.lux-dashboard .tone-green {
    --tone: #287653;
    --tone-soft: #e8f2eb;
}

.lux-dashboard .tone-blue {
    --tone: #4b779e;
    --tone-soft: #eaf1f7;
}

.lux-dashboard .tone-amber {
    --tone: #b48337;
    --tone-soft: #f8f0e1;
}

.lux-dashboard .tone-purple {
    --tone: #82649e;
    --tone-soft: #f0ebf5;
}

.lux-dashboard .tone-teal {
    --tone: #39867e;
    --tone-soft: #e8f3f1;
}

.lux-dashboard .tone-rose {
    --tone: #b66b65;
    --tone-soft: #f8edeb;
}

/* Common dashboard panels */

.lux-dashboard .dash-card {
    height: 100%;
    overflow: hidden;
    border: 1px solid var(--lux-border);
    border-radius: 16px;
    background: #fff;
    box-shadow: 0 3px 14px rgba(33, 55, 42, .035);
}

.lux-dashboard .dash-card .card-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 18px 21px;
    background: #fff;
    border-bottom: 1px solid #edf0ea;
}

.lux-dashboard .dash-card .card-header h6 {
    color: #2d4939;
    font-size: 13px;
    font-weight: 750;
    margin: 0 0 4px;
}

.lux-dashboard .dash-card .card-header small {
    color: #98a198;
    font-size: 10px;
}

.lux-dashboard .dash-card .card-body {
    padding: 21px;
    background: #fff;
}

/* Charts */

.lux-dashboard .chart-bars {
    display: flex;
    align-items: flex-end;
    gap: 13px;
    height: 190px;
    padding: 10px 4px 0;
    border-bottom: 1px solid #edf0e9;
}

.lux-dashboard .chart-column {
    flex: 1;
    min-width: 0;
    height: 100%;
    display: flex;
    flex-direction: column;
    justify-content: flex-end;
    align-items: center;
    gap: 8px;
}

.lux-dashboard .bar-value {
    color: #78877b;
    font-size: 10px;
    font-weight: 650;
    white-space: nowrap;
}

.lux-dashboard .chart-column .bar {
    width: min(32px, 75%);
    min-height: 3px;
    border-radius: 7px 7px 2px 2px;
    background: linear-gradient(180deg, #82b496, #28704e);
    transition: opacity .2s ease;
}

.lux-dashboard .chart-column .bar:hover {
    opacity: .75;
}

.lux-dashboard .chart-column .bar.revenue {
    background: linear-gradient(180deg, #e8c888, #b88943);
}

.lux-dashboard .chart-column .bar-month {
    color: #89958b;
    font-size: 10px;
}

.lux-dashboard .chart-legend {
    display: flex;
    align-items: center;
    gap: 8px;
    color: #87948a;
    font-size: 11px;
    margin-top: 15px;
}

.lux-dashboard .legend-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #398264;
}

.lux-dashboard .legend-dot.amber {
    background: #c69a54;
}

/* Booking status overview */

.lux-dashboard .status-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 13px;
}

.lux-dashboard .status-row {
    padding: 14px 15px;
    margin: 0;
    border: 1px solid #edf0e9;
    border-radius: 12px;
    background: #fafbf8;
}

.lux-dashboard .status-meta {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    color: #66776b;
    font-size: 11px;
    margin-bottom: 10px;
}

.lux-dashboard .status-meta strong {
    color: #304a39;
    font-weight: 750;
    white-space: nowrap;
}

.lux-dashboard .status-track {
    height: 7px;
    width: 100%;
    background: #e9eee8;
    border-radius: 20px;
    overflow: hidden;
}

.lux-dashboard .status-fill {
    height: 100%;
    border-radius: 20px;
    transition: width .4s ease;
}

/* Quick access */

.lux-dashboard .quick-link {
    display: flex;
    align-items: center;
    gap: 13px;
    min-height: 77px;
    height: 100%;
    padding: 14px 16px;
    border: 1px solid #e8ece5;
    border-radius: 14px;
    background: #fff;
    text-decoration: none;
    box-shadow: 0 3px 12px rgba(33, 55, 42, .025);
    transition: transform .2s ease, border-color .2s ease, box-shadow .2s ease;
}

.lux-dashboard .quick-link:hover {
    background: #f8faf6;
    border-color: #cbdccf;
    transform: translateY(-3px);
    box-shadow: 0 9px 20px rgba(33, 55, 42, .07);
}

.lux-dashboard .quick-icon {
    width: 44px;
    height: 44px;
    flex: 0 0 44px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 13px;
    font-size: 21px;
}

.lux-dashboard .quick-link strong {
    display: block;
    color: #304b3a;
    font-size: 12px;
    font-weight: 750;
    margin-bottom: 4px;
}

.lux-dashboard .quick-link small {
    display: block;
    color: #929d93;
    font-size: 10px;
    line-height: 1.5;
}

.lux-dashboard .quick-arrow {
    margin-left: auto;
    color: #a2aea4;
    font-size: 15px;
}

.lux-dashboard .quick-green .quick-icon {
    background: #e6f1e8;
    color: #28704c;
}

.lux-dashboard .quick-blue .quick-icon {
    background: #eaf1f7;
    color: #477ca8;
}

.lux-dashboard .quick-orange .quick-icon {
    background: #f8efdf;
    color: #a8792c;
}

.lux-dashboard .quick-purple .quick-icon {
    background: #f0ebf5;
    color: #8061a0;
}

.lux-dashboard .quick-teal .quick-icon {
    background: #e6f2ef;
    color: #36847e;
}

/* Recent bookings */

.lux-dashboard .booking-table {
    width: 100%;
    margin: 0;
    white-space: nowrap;
}

.lux-dashboard .booking-table thead th {
    background: #f7f8f4;
    color: #879388;
    font-size: 10px;
    font-weight: 750;
    text-transform: uppercase;
    letter-spacing: .55px;
    padding: 15px 17px;
    border-bottom: 1px solid #e9ede6;
}

.lux-dashboard .booking-table tbody td {
    color: #647368;
    font-size: 11px;
    padding: 15px 17px;
    vertical-align: middle;
    background: #fff;
    border-color: #eff1ec;
}

.lux-dashboard .booking-table tbody tr {
    transition: background .2s ease;
}

.lux-dashboard .booking-table tbody tr:hover td {
    background: #fafbf8;
}

.lux-dashboard .booking-ref {
    color: #28704e;
    font-weight: 750;
    text-decoration: none;
}

.lux-dashboard .booking-ref:hover {
    color: #174b3d;
    text-decoration: underline;
}

.lux-dashboard .booking-customer {
    color: #354c3e;
    font-weight: 650;
}

.lux-dashboard .status-pill {
    display: inline-flex;
    align-items: center;
    padding: 6px 11px;
    border-radius: 30px;
    background: #edf3ed;
    color: #426a4e;
    font-size: 10px;
    font-weight: 750;
}

/* Empty state */

.lux-dashboard .empty-state {
    text-align: center;
    padding: 34px 12px;
    color: #929e94;
    font-size: 12px;
}

.lux-dashboard .empty-state .material-icons-outlined {
    display: block;
    color: #b3c1b5;
    font-size: 34px;
    margin-bottom: 10px;
}

/* View all link */

.lux-dashboard .view-all-link {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    color: #287354;
    font-size: 11px;
    font-weight: 750;
    text-decoration: none;
}

.lux-dashboard .view-all-link:hover {
    color: #10382e;
}

/* Responsive */

@media (max-width: 991px) {
    .lux-dashboard .welcome-panel .card-body {
        padding: 26px;
    }

    .lux-dashboard .stat-value {
        font-size: 24px;
    }
}

@media (max-width: 767px) {
    .lux-dashboard .dash-heading h4 {
        font-size: 21px;
    }

    .lux-dashboard .welcome-panel .card-body {
        padding: 23px;
    }

    .lux-dashboard .welcome-panel h3 {
        font-size: 22px;
    }

    .lux-dashboard .stat-card .card-body {
        padding: 15px 14px 14px 17px;
    }

    .lux-dashboard .stat-value {
        font-size: 22px;
    }

    .lux-dashboard .stat-icon {
        width: 39px;
        height: 39px;
        font-size: 19px;
    }

    .lux-dashboard .chart-bars {
        gap: 7px;
    }

    .lux-dashboard .status-grid {
        grid-template-columns: 1fr;
    }

    .lux-dashboard .dash-card .card-body {
        padding: 16px;
    }
}

@media (max-width: 420px) {
    .lux-dashboard .dash-date {
        width: 100%;
        justify-content: center;
    }

    .lux-dashboard .stat-label {
        font-size: 10px;
    }

    .lux-dashboard .stat-value {
        font-size: 20px;
    }

    .lux-dashboard .quick-link {
        padding: 12px;
    }
}
</style>
@endpush


<div class="lux-dashboard">

    {{-- PAGE HEADING --}}
    <div class="dash-heading">
        <div>
            <h4>Dashboard</h4>
            <p>Your business overview and daily operations at a glance.</p>
        </div>

        <!--<div class="dash-date">-->
        <!--    <span class="material-icons-outlined" style="font-size:16px">calendar_today</span>-->
        <!--    {{ now()->format('D, d M Y') }}-->
        <!--</div>-->
    </div>


    {{-- WELCOME BANNER --}}
    <div class="card welcome-panel">
        <div class="card-body">
            <div class="row align-items-center">
                <div class="col-md-9">
                    <div class="welcome-label">LuxyBiz Management Portal</div>

                    <h3>
                        {{ $greeting }},
                        {{ $user->is_super ? 'Admin' : $user->name }}!
                    </h3>

                    <p>
                        Welcome to your workspace. Monitor bookings, manage tour
                        packages and keep track of your business activities from
                        one place.
                    </p>
                </div>

                <div class="col-md-3 d-none d-md-flex justify-content-end">
                    <div class="welcome-icon">
                        <span class="material-icons-outlined">travel_explore</span>
                    </div>
                </div>
            </div>
        </div>
    </div>


    {{-- BUSINESS OVERVIEW --}}
    <div class="section-title">
        <h5>Business Overview</h5>
        <span>Live database summary</span>
    </div>

    <div class="row g-3">

        @if ($permissions['bookings'])
            <div class="col-6 col-xl-3">
                <a href="{{route('admin.bookings.index')}}">
                <div class="stat-card tone-green">
                    <div class="card-body">
                        <div class="stat-top">
                            <div class="stat-icon">
                                <span class="material-icons-outlined">event_available</span>
                            </div>
                            <span class="material-icons-outlined stat-arrow">trending_up</span>
                        </div>
                        <div class="stat-label">Total Bookings</div>
                        <h3 class="stat-value">{{ number_format($stats['bookings']) }}</h3>
                        <div class="stat-foot">All booking records</div>
                    </div>
                </div>
                </a>
            </div>

            {{-- <div class="col-6 col-xl-3">
                <div class="stat-card tone-amber">
                    <div class="card-body">
                        <div class="stat-top">
                            <div class="stat-icon">
                                <span class="material-icons-outlined">pending_actions</span>
                            </div>
                            <span class="material-icons-outlined stat-arrow">schedule</span>
                        </div>
                        <div class="stat-label">Needs Attention</div>
                        <h3 class="stat-value">{{ number_format($stats['pending_bookings']) }}</h3>
                        <div class="stat-foot">Pending and processing bookings</div>
                    </div>
                </div>
            </div> --}}
        @endif

        @if ($permissions['payments'])
            <div class="col-6 col-xl-3">
                <a href="{{route('admin.payments.index')}}">
                <div class="stat-card tone-purple">
                    <div class="card-body">
                        <div class="stat-top">
                            <div class="stat-icon">
                                <span class="material-icons-outlined">account_balance_wallet</span>
                            </div>
                            <span class="material-icons-outlined stat-arrow">payments</span>
                        </div>
                        <div class="stat-label">Collected Revenue</div>
                        <h3 class="stat-value">₹{{ number_format($stats['revenue'], 0) }}</h3>
                        <div class="stat-foot">Based on paid booking records</div>
                    </div>
                </div>
                </a>
            </div>
        @endif

        @if ($permissions['customers'])
            <div class="col-6 col-xl-3">
                <a href="{{route('admin.customers.index')}}">
                <div class="stat-card tone-blue">
                    <div class="card-body">
                        <div class="stat-top">
                            <div class="stat-icon">
                                <span class="material-icons-outlined">groups</span>
                            </div>
                            <span class="material-icons-outlined stat-arrow">people</span>
                        </div>
                        <div class="stat-label">Customers</div>
                        <h3 class="stat-value">{{ number_format($stats['customers']) }}</h3>
                        <div class="stat-foot">Customer accounts</div>
                    </div>
                </div>
                </a>
            </div>
        @endif

        @if ($permissions['packages'])
            <div class="col-6 col-xl-3">
                <a href="{{route('admin.tour-packages.index')}}">
                <div class="stat-card tone-teal">
                    <div class="card-body">
                        <div class="stat-top">
                            <div class="stat-icon">
                                <span class="material-icons-outlined">explore</span>
                            </div>
                            <span class="material-icons-outlined stat-arrow">map</span>
                        </div>
                        <div class="stat-label">Active Packages</div>
                        <h3 class="stat-value">{{ number_format($stats['packages']) }}</h3>
                        <div class="stat-foot">Published tour packages</div>
                    </div>
                </div>
                </a>
            </div>
        @endif

        @if ($permissions['departures'])
            <div class="col-6 col-xl-3">
                <a href="{{route('admin.departures.index')}}">
                <div class="stat-card tone-green">
                    <div class="card-body">
                        <div class="stat-top">
                            <div class="stat-icon">
                                <span class="material-icons-outlined">flight_takeoff</span>
                            </div>
                            <span class="material-icons-outlined stat-arrow">event</span>
                        </div>
                        <div class="stat-label">Upcoming Travel Dates</div>
                        <h3 class="stat-value">{{ number_format($stats['upcoming_departures']) }}</h3>
                        <div class="stat-foot">Distinct upcoming travel dates</div>
                    </div>
                </div>
                </a>
            </div>
        @endif

        @if ($permissions['contact'])
            <div class="col-6 col-xl-3">
                <a href="{{route('admin.contact.enquiries.index')}}">
                <div class="stat-card tone-rose">
                    <div class="card-body">
                        <div class="stat-top">
                            <div class="stat-icon">
                                <span class="material-icons-outlined">mark_email_unread</span>
                            </div>
                            <span class="material-icons-outlined stat-arrow">mail</span>
                        </div>
                        <div class="stat-label">Contact Enquiries</div>
                        <h3 class="stat-value">{{ number_format($stats['contact_enquiries']) }}</h3>
                        <div class="stat-foot">Total website enquiries</div>
                    </div>
                </div>
                </a>
            </div>
        @endif

        @if ($permissions['customize'])
            <div class="col-6 col-xl-3">
                <a href="{{route('admin.customize.enquiries.index')}}">
                <div class="stat-card tone-purple">
                    <div class="card-body">
                        <div class="stat-top">
                            <div class="stat-icon">
                                <span class="material-icons-outlined">auto_awesome</span>
                            </div>
                            <span class="material-icons-outlined stat-arrow">forum</span>
                        </div>
                        <div class="stat-label">Customize Enquiries</div>
                        <h3 class="stat-value">{{ number_format($stats['customize_enquiries']) }}</h3>
                        <div class="stat-foot">Custom trip requests</div>
                    </div>
                </div>
                </a>
            </div>
        @endif

        @if ($permissions['users'])
            <div class="col-6 col-xl-3">
                <a href="{{route('admin.users.index')}}">
                <div class="stat-card tone-blue">
                    <div class="card-body">
                        <div class="stat-top">
                            <div class="stat-icon">
                                <span class="material-icons-outlined">manage_accounts</span>
                            </div>
                            <span class="material-icons-outlined stat-arrow">groups</span>
                        </div>
                        <div class="stat-label">Staff Accounts</div>
                        <h3 class="stat-value">{{ number_format($stats['users']) }}</h3>
                        <div class="stat-foot">Admin and team accounts</div>
                    </div>
                </div>
                </a>
            </div>
        @endif

    </div>


    {{-- PERFORMANCE ANALYTICS --}}
    @if ($permissions['bookings'] || $permissions['payments'])
        <div class="section-title">
            <h5>Performance Analytics</h5>
            <span>Last 6 months</span>
        </div>

        <div class="row g-3">

            @if ($permissions['bookings'])
                <div class="col-xl-7">
                    <div class="dash-card">
                        <div class="card-header">
                            <div>
                                <h6>Booking Trends</h6>
                                <small>Monthly booking activity</small>
                            </div>
                            <span class="material-icons-outlined" style="color:#398264;font-size:23px">bar_chart</span>
                        </div>

                        <div class="card-body">
                            @if (collect($monthlyBookings)->sum('count') > 0)
                                <div class="chart-bars">
                                    @foreach ($monthlyBookings as $month)
                                        <div class="chart-column">
                                            <span class="bar-value">{{ $month['count'] }}</span>
                                            <div
                                                class="bar"
                                                style="height:{{ max(3, ($month['count'] / $maxBookings) * 125) }}px"
                                                title="{{ $month['count'] }} bookings"
                                            ></div>
                                            <span class="bar-month">{{ $month['label'] }}</span>
                                        </div>
                                    @endforeach
                                </div>

                                <div class="chart-legend">
                                    <span class="legend-dot"></span>
                                    Bookings per month
                                </div>
                            @else
                                <div class="empty-state">
                                    <span class="material-icons-outlined">bar_chart</span>
                                    No booking activity available for this period.
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            @endif

            @if ($permissions['payments'])
                <div class="{{ $permissions['bookings'] ? 'col-xl-5' : 'col-xl-12' }}">
                    <div class="dash-card">
                        <div class="card-header">
                            <div>
                                <h6>Revenue Overview</h6>
                                <small>Paid bookings by month</small>
                            </div>
                            <span class="material-icons-outlined" style="color:#bd8735;font-size:23px">monitoring</span>
                        </div>

                        <div class="card-body">
                            @if (collect($monthlyRevenue)->sum('amount') > 0)
                                <div class="chart-bars">
                                    @foreach ($monthlyRevenue as $month)
                                        <div class="chart-column">
                                            <span class="bar-value">
                                                {{ $month['amount'] >= 100000
                                                    ? number_format($month['amount'] / 100000, 1).'L'
                                                    : number_format($month['amount'] / 1000, 0).'k' }}
                                            </span>
                                            <div
                                                class="bar revenue"
                                                style="height:{{ max(3, ($month['amount'] / $maxRevenue) * 125) }}px"
                                                title="₹{{ number_format($month['amount'], 2) }}"
                                            ></div>
                                            <span class="bar-month">{{ $month['label'] }}</span>
                                        </div>
                                    @endforeach
                                </div>

                                <div class="chart-legend">
                                    <span class="legend-dot amber"></span>
                                    Revenue collected
                                </div>
                            @else
                                <div class="empty-state">
                                    <span class="material-icons-outlined">monitoring</span>
                                    No paid booking revenue available for this period.
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            @endif

        </div>
    @endif


    {{-- BOOKING STATUS --}}
    @if ($permissions['bookings'])
        <div class="section-title">
            <h5>Booking Status</h5>
            <span>Current booking distribution</span>
        </div>

        <div class="dash-card status-card">
            <div class="card-body status-grid">

                @forelse ($bookingStatus as $status)
                    <div class="status-row">
                        <div class="status-meta">
                            <span>{{ $status['label'] }}</span>
                            <strong>
                                {{ $status['count'] }}
                                <span class="text-muted fw-normal">
                                    ({{ $status['percentage'] }}%)
                                </span>
                            </strong>
                        </div>

                        <div class="status-track">
                            <div
                                class="status-fill"
                                style="
                                    width:{{ $status['percentage'] }}%;
                                    background:{{ $statusColors[$status['label']] ?? '#6c8e7c' }};
                                "
                            ></div>
                        </div>
                    </div>
                @empty
                    <div class="empty-state" style="grid-column:1/-1">
                        <span class="material-icons-outlined">donut_large</span>
                        No booking records are available yet.
                    </div>
                @endforelse

            </div>
        </div>
    @endif


    {{-- QUICK ACCESS --}}
    @if (count($quickLinks))
        <div class="section-title">
            <h5>Quick Access</h5>
            <span>Shortcuts to your permitted modules</span>
        </div>

        <div class="row g-3">

            @foreach ($quickLinks as $link)
                <div class="col-sm-6 col-xl-4">
                    <a href="{{ $link['url'] }}" class="quick-link quick-{{ $link['color'] }}">

                        <div class="quick-icon">
                            @php
                                $materialIcons = [
                                    'bi-calendar-check' => 'event_available',
                                    'bi-map' => 'map',
                                    'bi-calendar-event' => 'event',
                                    'bi-wallet2' => 'account_balance_wallet',
                                    'bi-people' => 'groups',
                                    'bi-chat-left-text' => 'chat',
                                    'bi-stars' => 'auto_awesome',
                                ];
                            @endphp

                            <span class="material-icons-outlined">
                                {{ $materialIcons[$link['icon']] ?? 'apps' }}
                            </span>
                        </div>

                        <div>
                            <strong>{{ $link['title'] }}</strong>
                            <small>{{ $link['description'] }}</small>
                        </div>

                        <span class="material-icons-outlined quick-arrow">arrow_forward_ios</span>
                    </a>
                </div>
            @endforeach

        </div>
    @endif


    {{-- RECENT BOOKINGS --}}
    @if ($permissions['bookings'])
        <div class="section-title">
            <h5>Recent Bookings</h5>

            <a href="{{ route('admin.bookings.index') }}" class="view-all-link">
                View all
                <span class="material-icons-outlined" style="font-size:15px">arrow_forward</span>
            </a>
        </div>

        <div class="dash-card">
            <div class="table-responsive">
                <table class="table booking-table align-middle">
                    <thead>
                        <tr>
                            <th>Booking Reference</th>
                            <th>Customer</th>
                            <th>Booking Date</th>
                            <th>Travel Date</th>
                            <th>Amount</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($recentBookings as $booking)
                            <tr>
                                <td>
                                    <a
                                        href="{{ route('admin.bookings.show', $booking->id) }}"
                                        class="booking-ref"
                                    >
                                        {{ $booking->reference }}
                                    </a>
                                </td>

                                <td>
                                    <span class="booking-customer">
                                        {{ $booking->customer_name ?: 'Guest customer' }}
                                    </span>
                                </td>

                                <td>
                                    {{ $booking->booking_date
                                        ? \Carbon\Carbon::parse($booking->booking_date)->format('d M Y')
                                        : '—' }}
                                </td>
                                
                                <td>
                                    {{ $booking->travel_start_date
                                        ? \Carbon\Carbon::parse($booking->travel_start_date)->format('d M Y')
                                        : '—' }}
                                </td>

                                <td>
                                    @if (($booking->currency ?? 'INR') === 'INR')
                                        ₹{{ number_format((float) $booking->total_amount, 2) }}
                                    @else
                                        {{ $booking->currency }} {{ number_format((float) $booking->total_amount, 2) }}
                                    @endif
                                </td>

                                <td>
                                    <span class="status-pill">
                                        {{ \Illuminate\Support\Str::headline($booking->status) }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5">
                                    <div class="empty-state">
                                        <span class="material-icons-outlined">event_busy</span>
                                        No bookings found yet.
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>

                </table>
            </div>
        </div>
    @endif

</div>

@endsection

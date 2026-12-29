
@extends('admin.layouts.master')

@section('title', 'Departure Summary')

@push('css')
<style>
.departure-page {
    --dep-green: #174b3d;
    --dep-muted: #829087;
    --dep-border: #e7ece6;
    color: #263b30;
}

.departure-page .dep-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    margin-bottom: 22px;
}

.departure-page .dep-heading h4 {
    font-size: 23px;
    font-weight: 750;
    color: var(--dep-green);
    margin: 0 0 5px;
}

.departure-page .dep-heading p {
    color: var(--dep-muted);
    font-size: 12px;
    margin: 0;
}

.departure-page .dep-card {
    background: #fff;
    border: 1px solid var(--dep-border);
    border-radius: 14px;
    box-shadow: 0 3px 13px rgba(30, 55, 39, .035);
    overflow: hidden;
}

.departure-page .dep-card .card-body {
    padding: 20px;
}

.departure-page .dep-stat {
    height: 100%;
    padding: 18px;
    border: 1px solid var(--dep-border);
    border-radius: 13px;
    background: #fff;
}

.departure-page .dep-stat-label {
    color: var(--dep-muted);
    font-size: 11px;
    font-weight: 650;
    margin-bottom: 8px;
}

.departure-page .dep-stat-value {
    color: var(--dep-green);
    font-size: 25px;
    font-weight: 800;
    margin: 0;
}

.departure-page .dep-stat-icon {
    width: 42px;
    height: 42px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 12px;
    background: #eaf2eb;
    color: #287653;
    font-size: 21px;
}

.departure-page .form-label {
    color: #53675a;
    font-size: 11px;
    font-weight: 700;
    margin-bottom: 7px;
}

.departure-page .form-control {
    min-height: 42px;
    border-color: #e2e9e1;
    border-radius: 9px;
    font-size: 12px;
    box-shadow: none;
}

.departure-page .form-control:focus {
    border-color: #79a78a;
    box-shadow: 0 0 0 3px rgba(40, 118, 83, .09);
}

.departure-page .dep-filter-btn {
    min-height: 42px;
    border: 0;
    border-radius: 9px;
    background: var(--dep-green);
    color: #fff;
    font-size: 12px;
    font-weight: 700;
}

.departure-page .dep-filter-btn:hover {
    background: #24644d;
    color: #fff;
}

.departure-page .dep-reset {
    color: #6c7d70;
    font-size: 11px;
    text-decoration: none;
}

.departure-page .dep-reset:hover {
    color: var(--dep-green);
}

.departure-page .dep-table {
    margin: 0;
    white-space: nowrap;
}

.departure-page .dep-table thead th {
    padding: 14px 16px;
    background: #f6f8f4;
    color: #829087;
    font-size: 10px;
    font-weight: 750;
    letter-spacing: .45px;
    text-transform: uppercase;
    border-bottom: 1px solid var(--dep-border);
}

.departure-page .dep-table tbody td {
    padding: 15px 16px;
    color: #586b5e;
    font-size: 12px;
    vertical-align: middle;
    border-color: #edf0eb;
}

.departure-page .dep-table tbody tr:hover td {
    background: #fafcf9;
}

.departure-page .dep-package {
    color: #2c4938;
    font-weight: 750;
}

.departure-page .dep-category {
    display: inline-block;
    padding: 5px 9px;
    border-radius: 20px;
    background: #eef3ed;
    color: #55715b;
    font-size: 10px;
    font-weight: 650;
}

.departure-page .dep-date {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    color: #3e5e49;
    font-weight: 650;
}

.departure-page .dep-count {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 34px;
    height: 30px;
    padding: 0 9px;
    border-radius: 9px;
    background: #e8f2eb;
    color: #287653;
    font-weight: 800;
    text-decoration: none;
}

.departure-page .dep-count:hover {
    background: #d8eadc;
}

.departure-page .dep-action {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 8px 12px;
    border-radius: 8px;
    background: #174b3d;
    color: #fff;
    font-size: 10px;
    font-weight: 700;
    text-decoration: none;
}

.departure-page .dep-action:hover {
    background: #28664c;
    color: #fff;
}

.departure-page .dep-empty {
    padding: 40px 15px;
    text-align: center;
    color: #8b998e;
    font-size: 12px;
}

.departure-page .dep-empty .material-icons-outlined {
    display: block;
    margin-bottom: 9px;
    color: #b3c2b5;
    font-size: 35px;
}

.departure-page .pagination {
    margin-bottom: 0;
}

.departure-page .page-link {
    color: var(--dep-green);
    font-size: 11px;
}

.departure-page .page-item.active .page-link {
    background: var(--dep-green);
    border-color: var(--dep-green);
}

@media(max-width:767px) {
    .departure-page .dep-card .card-body {
        padding: 15px;
    }

    .departure-page .dep-heading h4 {
        font-size: 20px;
    }
}
</style>
@endpush

@section('content')

<div class="container-fluid departure-page">

    <div class="dep-heading">
        <div>
            <h4>Departure Summary</h4>
            <p>View package travel dates and their associated bookings.</p>
        </div>
    </div>

    {{-- SUMMARY CARDS --}}
    <div class="row g-3 mb-4">

        <div class="col-md-4">
            <div class="dep-stat">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="dep-stat-label">Departure Groups</div>
                        <h3 class="dep-stat-value">{{ number_format($totalDepartures) }}</h3>
                    </div>
                    <div class="dep-stat-icon">
                        <span class="material-icons-outlined">calendar_month</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="dep-stat">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="dep-stat-label">Bookings on This Page</div>
                        <h3 class="dep-stat-value">{{ number_format($totalBookings) }}</h3>
                    </div>
                    <div class="dep-stat-icon">
                        <span class="material-icons-outlined">event_available</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="dep-stat">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="dep-stat-label">Travellers on This Page</div>
                        <h3 class="dep-stat-value">{{ number_format($totalTravelers) }}</h3>
                    </div>
                    <div class="dep-stat-icon">
                        <span class="material-icons-outlined">groups</span>
                    </div>
                </div>
            </div>
        </div>

    </div>

    {{-- FILTERS --}}
    <div class="dep-card mb-4">
        <div class="card-body">

            <div class="mb-3">
                <h6 class="mb-1 fw-bold" style="color:#284a37">Filter Departures</h6>
                <small class="text-muted">Search by package, category or travel date.</small>
            </div>

            <form method="GET" action="{{ route('admin.departures.index') }}">
                <div class="row align-items-end g-3">

                    <div class="col-lg-4 col-md-6">
                        <label class="form-label">Package Name</label>
                        <input
                            type="text"
                            name="search"
                            class="form-control"
                            placeholder="Enter package name"
                            value="{{ request('search') }}"
                        >
                    </div>

                    <div class="col-lg-3 col-md-6">
                        <label class="form-label">Category</label>
                        <select name="category_id" class="form-control">
                            <option value="">All Categories</option>
                            @foreach($categories as $category)
                                <option
                                    value="{{ $category->id }}"
                                    @selected(request('category_id') == $category->id)
                                >
                                    {{ $category->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-lg-3 col-md-6">
                        <label class="form-label">Travel Date</label>
                        <input
                            type="date"
                            name="travel_date"
                            class="form-control"
                            value="{{ request('travel_date') }}"
                        >
                    </div>

                    <div class="col-lg-2 col-md-6">
                        <button type="submit" class="btn dep-filter-btn w-100">
                            <span class="material-icons-outlined align-middle" style="font-size:16px">search</span>
                            Filter
                        </button>
                    </div>

                </div>

                @if(request()->hasAny(['search', 'category_id', 'travel_date']))
                    <div class="mt-3">
                        <a href="{{ route('admin.departures.index') }}" class="dep-reset">
                            <span class="material-icons-outlined align-middle" style="font-size:15px">refresh</span>
                            Clear filters
                        </a>
                    </div>
                @endif
            </form>

        </div>
    </div>

    {{-- DEPARTURE TABLE --}}
    <div class="dep-card">

        <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap gap-2"
             style="padding:18px 20px;border-bottom:1px solid #e7ece6">
            <div>
                <h6 class="mb-1 fw-bold" style="color:#284a37">Package Travel Schedule</h6>
                <small class="text-muted">Each row represents one package and travel date.</small>
            </div>
            <span class="text-muted" style="font-size:11px">
                {{ $summaries->total() }} records
            </span>
        </div>

        <div class="table-responsive">
            <table class="table dep-table align-middle">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Package</th>
                        <th>Category</th>
                        <th>Travel Date</th>
                        <th>Bookings</th>
                        <th>Travellers</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($summaries as $summary)
                        @php
                            $bookingUrl = route('admin.departures.bookings', [
                                'package' => $summary->package_id,
                                'travel_date' => $summary->travel_start_date,
                            ]);
                        @endphp

                        <tr>
                            <td>{{ $summaries->firstItem() + $loop->index }}</td>

                            <td>
                                <span class="dep-package">{{ $summary->package_title }}</span>
                            </td>

                            <td>
                                <span class="dep-category">
                                    {{ $summary->category_name ?? 'Uncategorised' }}
                                </span>
                            </td>

                            <td>
                                <span class="dep-date">
                                    <span class="material-icons-outlined" style="font-size:16px">event</span>
                                    {{ \Carbon\Carbon::parse($summary->travel_start_date)->format('d M Y') }}
                                </span>
                            </td>

                            <td>
                                <a href="{{ $bookingUrl }}" class="dep-count">
                                    {{ $summary->booking_count }}
                                </a>
                            </td>

                            <td>
                                <strong>{{ number_format($summary->traveler_count) }}</strong>
                            </td>

                            <td>
                                <a href="{{ $bookingUrl }}" class="dep-action">
                                    View Bookings
                                    <span class="material-icons-outlined" style="font-size:14px">arrow_forward</span>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <div class="dep-empty">
                                    <span class="material-icons-outlined">event_busy</span>
                                    <strong class="d-block mb-1">No departures found</strong>
                                    No bookings match the selected filters.
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($summaries->hasPages())
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 p-3 border-top">
                <small class="text-muted">
                    Showing {{ $summaries->firstItem() }}–{{ $summaries->lastItem() }}
                    of {{ $summaries->total() }}
                </small>
                {{ $summaries->links() }}
            </div>
        @endif

    </div>

</div>

@endsection


@extends('admin.layouts.master')

@section('content')
<div class="container-fluid">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4>Departure Summary</h4>
    </div>

    {{-- Filters --}}
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.departures.index') }}">
                <div class="row align-items-end">

                    <div class="col-md-4 mb-3">
                        <label>Package Name</label>
                        <input
                            type="text"
                            name="search"
                            class="form-control"
                            placeholder="Search package..."
                            value="{{ request('search') }}"
                        >
                    </div>

                    <div class="col-md-3 mb-3">
                        <label>Category</label>
                        <select name="category_id" class="form-control">
                            <option value="">All Categories</option>
                            @foreach($categories as $category)
                                <option
                                    value="{{ $category->id }}"
                                    {{ request('category_id') == $category->id ? 'selected' : '' }}
                                >
                                    {{ $category->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-3 mb-3">
                        <label>Travel Date</label>
                        <input
                            type="date"
                            name="travel_date"
                            class="form-control"
                            value="{{ request('travel_date') }}"
                        >
                    </div>

                    <div class="col-md-2 mb-3">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-search"></i> Filter
                        </button>
                    </div>

                </div>

                <a href="{{ route('admin.departures.index') }}" class="btn btn-sm btn-secondary">
                    Reset Filters
                </a>
            </form>
        </div>
    </div>

    {{-- Summary table --}}
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">Package Travel Summary</h5>
        </div>

        <div class="card-body table-responsive">
            <table class="table table-bordered table-hover">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Package Name</th>
                        <th>Category</th>
                        <th>Travel Date</th>
                        <th>Booking Count</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($summaries as $summary)
                        <tr>
                            <td>{{ $summaries->firstItem() + $loop->index }}</td>

                            <td>{{ $summary->package_title }}</td>

                            <td>{{ $summary->category_name ?? '-' }}</td>

                            <td>
                                {{ \Carbon\Carbon::parse($summary->travel_start_date)->format('d M Y') }}
                            </td>

                            <td>
                                <a href="{{ route('admin.departures.bookings', [
                                    'package' => $summary->package_id,
                                    'travel_date' => $summary->travel_start_date
                                ]) }}">
                                    {{ $summary->booking_count }}
                                </a>
                            </td>

                            <td>
                                <a
                                    href="{{ route('admin.departures.bookings', [
                                        'package' => $summary->package_id,
                                        'travel_date' => $summary->travel_start_date
                                    ]) }}"
                                    class="btn btn-sm btn-primary"
                                >
                                    View Bookings
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center">
                                No booking records found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            {{ $summaries->links() }}
        </div>
    </div>

</div>
@endsection

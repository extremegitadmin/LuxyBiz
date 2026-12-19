
@extends('admin.layouts.master')

@push('css')
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.bootstrap5.min.css">
<style>
    
</style>
@endpush


@section('content')

<div class="container-fluid">

    {{-- Page Header --}}
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="mb-0">Departure Summary</h4>
    </div>

    {{-- Filters --}}
    <div class="card mb-4">
        <div class="card-body">

            <form method="GET" action="{{ route('admin.departures.index') }}">

                <div class="row align-items-end">

                    <div class="col-md-4 mb-3">
                        <label class="form-label">Package Name</label>
                        <input
                            type="text"
                            name="search"
                            class="form-control"
                            placeholder="Search package..."
                            value="{{ request('search') }}"
                        >
                    </div>

                    <div class="col-md-3 mb-3">
                        <label class="form-label">Category</label>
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
                        <label class="form-label">Travel Date</label>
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

                <a href="{{ route('admin.departures.index') }}"
                   class="btn btn-sm btn-secondary">
                    Reset Filters
                </a>

            </form>

        </div>
    </div>


    {{-- Summary Table --}}
    <div class="card">

        <div class="card-header">
            <h5 class="mb-0">Package Travel Summary</h5>
        </div>

        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-bordered table-hover align-middle"
                       id="example2">

                    <thead class="table-light">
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
                        @foreach($summaries as $summary)
                            <tr>
                                <td>{{ $summaries->firstItem() + $loop->index }}</td>

                                <td>
                                    <strong>{{ $summary->package_title }}</strong>
                                </td>

                                <td>{{ $summary->category_name ?? '-' }}</td>

                                <td>
                                    {{ \Carbon\Carbon::parse($summary->travel_start_date)->format('d M Y') }}
                                </td>

                                <td>
                                    <a href="{{ route('admin.departures.bookings', [
                                        'package' => $summary->package_id,
                                        'travel_date' => $summary->travel_start_date
                                    ]) }}" class="fw-bold text-primary">
                                        {{ $summary->booking_count }}
                                    </a>
                                </td>

                                <td>
                                    <a href="{{ route('admin.departures.bookings', [
                                        'package' => $summary->package_id,
                                        'travel_date' => $summary->travel_start_date
                                    ]) }}" class="btn btn-sm btn-primary">
                                        View Bookings
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>

                </table>

            </div>

            {{-- Laravel Pagination --}}
            <div class="mt-3">
                {{ $summaries->links() }}
            </div>

        </div>
    </div>

</div>

@endsection


@push('scripts')

<!-- DataTables Core -->
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>

<!-- Buttons -->
<script src="https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.bootstrap5.min.js"></script>

<!-- Export Dependencies -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>

<!-- Export Buttons -->
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.print.min.js"></script>

<script>
$(document).ready(function () {

    if ($.fn.DataTable.isDataTable('#example2')) {
        $('#example2').DataTable().destroy();
    }

    $('#example2').DataTable({

        pageLength: 10,

        lengthMenu: [10, 25, 50, 100],

        searching: true,
        ordering: true,
        paging: false,
        info: true,

        dom: '<"row mb-3"<"col-md-6"B><"col-md-6"f>>rt<"row mt-3"<"col-md-6"i><"col-md-6"p>>',

        buttons: [
            'copyHtml5',
            'excelHtml5',
            'csvHtml5',
            'pdfHtml5',
            'print'
        ],

        language: {
            search: "Search:",
            lengthMenu: "Show _MENU_ entries",
            emptyTable: "No booking records available",
            zeroRecords: "No matching records found",
            info: "Showing _START_ to _END_ of _TOTAL_ entries",
            infoEmpty: "Showing 0 to 0 of 0 entries"
        },

        columnDefs: [
            {
                orderable: false,
                searchable: false,
                targets: [0, 5]
            }
        ]

    });

});
</script>

@endpush

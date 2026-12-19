@extends('admin.layouts.master')
@push('css')
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.bootstrap5.min.css">
<style>
     #example2 thead th {
        background: #f8f9fa;
        white-space: nowrap;
    }

    .dataTables_wrapper .dataTables_filter input,
    .dataTables_wrapper .dataTables_length select {
        border: 1px solid #dee2e6;
        border-radius: 6px;
        padding: 6px 10px;
    }
</style>
@endpush
@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="mb-0">Tour subcategories</h4>
        <a href="{{ route('admin.tour-subcategories.create', request()->filled('category') ? ['category' => request('category')] : []) }}" class="btn btn-primary">Add subcategory</a>
    </div>

    @include('admin.tour.partials.alerts')

    <form method="GET" class="row g-2 mb-3">
        <div class="col-md-4">
            <select name="category" class="form-select" onchange="this.form.submit()">
                <option value="">All categories</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected((string) request('category') === (string) $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
        </div>
    </form>
    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered align-middle" id="example2">
                    <thead>
                        <tr>
                            <th style="width:90px">Image</th>
                            <th>Category</th>
                            <th>Subcategory</th>
                            <th>Slug</th>
                            <th style="width:100px">Sort order</th>
                            <th style="width:100px">Packages</th>
                            <th style="width:100px">Status</th>
                            <th style="width:150px"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($subcategories as $sub)
                            <tr>
                                <td>
                                    @if ($sub->image_url)
                                        <img src="{{ $sub->image_url }}" alt="" class="rounded" style="width:70px;height:50px;object-fit:cover">
                                    @else
                                        <span class="text-muted small">&mdash;</span>
                                    @endif
                                </td>
                                <td>{{ $sub->category?->name }}</td>
                                <td><strong>{{ $sub->name }}</strong></td>
                                <td><code>{{ $sub->slug }}</code></td>
                                <td>{{ $sub->sort_order }}</td>
                                <td>{{ $sub->packages_count }}</td>
                                <td>
                                    <span class="badge {{ $sub->status ? 'bg-success' : 'bg-secondary' }}">
                                        {{ $sub->status ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                                <td>
                                    <div class="d-flex gap-1">
                                        <a href="{{ route('admin.tour-subcategories.edit', $sub) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                                        <form method="POST" action="{{ route('admin.tour-subcategories.destroy', $sub) }}" onsubmit="return confirm('Delete this subcategory?')">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center text-muted">No subcategories yet. Add a category first, then add a subcategory.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    {{ $subcategories->links() }}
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
<!-- <script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.print.min.js"></script> -->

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
        paging: true,
        info: true,

        dom: '<"row mb-3"<"col-md-6"B><"col-md-6"f>>rtip',

        buttons: [
            'copyHtml5',
            'excelHtml5',
            'csvHtml5',
            'pdfHtml5',
            'print'
        ],

        language: {
            emptyTable: "No categories available",
            zeroRecords: "No matching categories found"
        },

        columnDefs: [
            {
                orderable: false,
                searchable: false,
                targets: [0, 4]
            }
        ]

    });

});
</script>

@endpush
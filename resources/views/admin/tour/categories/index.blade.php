@extends('admin.layouts.master')
@push('css')
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.bootstrap5.min.css">
@endpush
@section('content')
<div class="container-fluid card-body">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="mb-0">Tour categories</h4>
        <a href="{{ route('admin.tour-categories.create') }}" class="btn btn-primary">Add category</a>
    </div>

    @include('admin.tour.partials.alerts')
    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <div class="table-responsive">
                    <table class="table table-bordered align-middle" id="example2">
                        <thead>
                            <tr>
                                <th style="width:90px">Image</th>
                                <th>Category</th>
                                <th>Slug</th>
                                <th style="width:100px">Sort order</th>
                                <th style="width:120px">Subcategories</th>
                                <th style="width:100px">Status</th>
                                <th style="width:150px"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($categories as $category)
                                <tr>
                                    <td>
                                        @if ($category->image_url)
                                            <img src="{{ $category->image_url }}" 
                                            alt="" class="rounded"style="width:70px;height:50px;object-fit:cover">
                                        @else
                                            <span class="text-muted small">No image</span>
                                        @endif
                                    </td>
                                    <td>
                                        <strong>{{ $category->name }}</strong>
                                        @if ($category->short_description)
                                            <div class="text-muted small">
                                            {{ \Illuminate\Support\Str::limit($category->short_description, 90)}}
                                            </div>
                                        @endif
                                    </td>
                                    <td><code>{{ $category->slug }}</code></td>
                                    <td>{{ $category->sort_order }}</td>
                                    <td>{{ $category->subcategories_count }}</td>
                                    <td>
                                        <span class="badge {{ $category->status ? 'bg-success' : 'bg-secondary' }}">
                                            {{ $category->status ? 'Active' : 'Inactive' }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="d-flex gap-1">
                                            <a href="{{ route('admin.tour-categories.edit', $category) }}" 
                                            class="btn btn-sm btn-outline-primary">Edit</a>
                                            <form method="POST" 
                                            action="{{ route('admin.tour-categories.destroy',$category) }}"
                                            onsubmit="return confirm('Delete this category?')">
                                                @csrf @method('DELETE')
                                                <button class="btn btn-sm btn-outline-danger">Delete</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="text-center text-muted">No categories yet. Add the first one.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    {{ $categories->links() }}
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
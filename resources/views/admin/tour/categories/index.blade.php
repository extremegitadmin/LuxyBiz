@extends('admin.layouts.master')
@push('css')
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.bootstrap5.min.css">
<style>
    #example2 {
        border-collapse: collapse !important;
        width: 100%;
    }

    #example2 th,
    #example2 td {
        border: 1px solid #dee2e6 !important;
        padding: 12px 15px;
        vertical-align: middle;
    }

    #example2 thead th {
        background-color: #f8f9fa;
        font-weight: 600;
    }

    #example2 tbody tr {
        border-bottom: 1px solid #dee2e6 !important;
    }

    #example2 tbody tr:hover {
        background-color: #f8f9fa;
    }
</style>
@endpush
@section('content')


@php
    $canadd = auth()->user()->can('admin.tour-categories.create');
    $canEdit   = auth()->user()->can('admin.tour-categories.edit');  
    $canDelete =  auth()->user()->can('admin.tour-categories.destroy');      
    $cols      = 5 + ($canadd ? 1 : 0) + ($canEdit ? 1 : 0);
@endphp

<div class="container-fluid card-body">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="mb-0">Tour categories</h4>
        <!-- <a href="{{ route('admin.tour-categories.create') }}" class="btn btn-primary">Add category</a> -->
        @if($canadd)
            <a href="{{ route('admin.tour-categories.create') }}" class="btn btn-primary">
                Add category
            </a>
        @endif
    </div>

    @include('admin.tour.partials.alerts')
    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <div class="table-responsive">
                    <table class="table table-bordered align-middle" id="example2">
                        <thead>
                            <tr>
                                <th style="width:12px">#</th>
                                <th>Category</th>
                                <th>Slug</th>
                                <th style="width:10px">order</th>
                                <!-- <th style="width:10px">Subcategories</th> -->
                                <th style="width:5px">Status</th>
                                <th style="width:15px"></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $i=1; ?>
                            @foreach($categories as $category)
                            
                                <tr>
                                    <td>
                                      {{$i}}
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
                                    <!-- <td>{{ $category->subcategories_count }}</td> -->
                                    <td>
                                        <span class="badge {{ $category->status ? 'bg-success' : 'bg-secondary' }}">
                                            {{ $category->status ? 'Active' : 'Inactive' }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="d-flex gap-1">

                                            {{-- Edit Permission --}}
                                            @if($canEdit)
                                                <a href="{{ route('admin.tour-categories.edit', $category->id) }}"
                                                class="btn btn-sm btn-outline-primary">
                                                    Edit
                                                </a>
                                            @endif

                                            {{-- Delete Permission --}}
                                            @if($canDelete)
                                                <form method="POST"
                                                    action="{{ route('admin.tour-categories.destroy', $category->id) }}"
                                                    onsubmit="return confirm('Delete this category?')">

                                                    @csrf
                                                    @method('DELETE')

                                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                                        Delete
                                                    </button>
                                                </form>
                                            @endif

                                        </div>
                                    </td>
                                </tr>
                            <?php $i++; ?>
                            @endforeach
                            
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
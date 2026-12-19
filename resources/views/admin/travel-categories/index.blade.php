@extends('admin.layouts.master')
@section('title', 'Travel categories')

@section('content')
    <div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
        <div class="breadcrumb-title">Travel categories</div>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger">
            <strong>Please fix the following:</strong>
            <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @can('admin.travel_categories.create')
    <div class="card">
        <div class="card-body p-4">
            <h5 class="mb-4">Add travel category</h5>
            <form class="row g-3" method="POST" action="{{ route('admin.travel-categories.store') }}">
                @csrf
                <div class="col-md-7">
                    <label class="form-label">Category name</label>
                    <input name="name" class="form-control" required maxlength="80" value="{{ old('name') }}" placeholder="e.g. Family">
                </div>
                <div class="col-md-3">
                    <label class="form-label">No. of members included</label>
                    <input name="members_included" type="number" min="1" max="100" class="form-control" required value="{{ old('members_included') }}">
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary px-4">Save</button>
                </div>
            </form>
        </div>
    </div>
    @endcan

    <div class="card">
        <div class="card-body">
            <h5 class="mb-4">Travel categories</h5>
            <div class="table-responsive">
                <table class="table table-striped table-bordered align-middle" style="width:100%">
                    <thead>
                        <tr>
                            <th>Category name</th>
                            <th style="width:220px">No. of members included</th>
                            @canany(['admin.travel_categories.edit', 'admin.travel_categories.delete'])<th class="text-end" style="width:170px">Actions</th>@endcanany
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($categories as $c)
                            @php $f = 'tc-' . $c->id; @endphp
                            <tr>
                                @can('admin.travel_categories.edit')
                                    <td><input form="{{ $f }}" name="name" value="{{ $c->name }}" class="form-control" required maxlength="80" aria-label="Category name"></td>
                                    <td><input form="{{ $f }}" name="members_included" type="number" min="1" max="100" value="{{ $c->members_included }}" class="form-control" required aria-label="No. of members included"></td>
                                @else
                                    <td>{{ $c->name }}</td>
                                    <td>{{ $c->members_included }}</td>
                                @endcan
                                @canany(['admin.travel_categories.edit', 'admin.travel_categories.delete'])
                                    <td class="text-end">
                                        @can('admin.travel_categories.edit')
                                            <form id="{{ $f }}" method="POST" action="{{ route('admin.travel-categories.update', $c) }}" class="d-inline">@csrf @method('PUT')
                                                <button class="btn btn-sm btn-primary">Save</button>
                                            </form>
                                        @endcan
                                        @can('admin.travel_categories.delete')
                                            <form method="POST" action="{{ route('admin.travel-categories.destroy', $c) }}" class="d-inline" onsubmit="return confirm('Delete this travel category?')">@csrf @method('DELETE')
                                                <button class="btn btn-sm btn-outline-danger">Delete</button>
                                            </form>
                                        @endcan
                                    </td>
                                @endcanany
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-center text-secondary">No travel categories yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

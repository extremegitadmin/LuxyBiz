@extends('admin.layouts.master')
@section('title', 'Health & intake master')

@section('content')
    <div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
        <div class="breadcrumb-title">Health &amp; intake master</div>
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

    @can('admin.health_intake_master.create')
    <div class="card">
        <div class="card-body p-4">
            <h5 class="mb-4">Add health &amp; intake entry</h5>
            <form class="row g-3" method="POST" action="{{ route('admin.health-intake-master.store') }}">
                @csrf
                <div class="col-md-6">
                    <label class="form-label" for="hi-name">Entry (shown in the booking page dropdown)</label>
                    <input id="hi-name" name="name" class="form-control" required maxlength="150" value="{{ old('name') }}" placeholder="e.g. Diabetes">
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="hi-order">Order</label>
                    <input id="hi-order" name="sort_order" type="number" min="0" max="65000" class="form-control" value="{{ old('sort_order') }}" placeholder="auto">
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="hi-active" checked>
                        <label class="form-check-label" for="hi-active">Show on website</label>
                    </div>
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
            <h5 class="mb-4">Health &amp; intake entries</h5>
            <div class="table-responsive">
                <table class="table table-striped table-bordered align-middle" style="width:100%">
                    <thead>
                        <tr>
                            <th>Entry</th>
                            <th style="width:110px">Order</th>
                            <th style="width:150px">Show on website</th>
                            @canany(['admin.health_intake_master.edit', 'admin.health_intake_master.delete'])<th class="text-end" style="width:170px">Actions</th>@endcanany
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($items as $i)
                            @php $f = 'hi-' . $i->id; @endphp
                            <tr>
                                @can('admin.health_intake_master.edit')
                                    <td><input form="{{ $f }}" name="name" value="{{ $i->name }}" class="form-control" required maxlength="150" aria-label="Entry"></td>
                                    <td><input form="{{ $f }}" name="sort_order" type="number" min="0" max="65000" value="{{ $i->sort_order }}" class="form-control" aria-label="Order"></td>
                                    <td><div class="form-check"><input form="{{ $f }}" class="form-check-input" type="checkbox" name="is_active" value="1" @checked($i->is_active) aria-label="Show on website"></div></td>
                                @else
                                    <td>{{ $i->name }}</td>
                                    <td>{{ $i->sort_order }}</td>
                                    <td>{{ $i->is_active ? 'Yes' : 'No' }}</td>
                                @endcan
                                @canany(['admin.health_intake_master.edit', 'admin.health_intake_master.delete'])
                                    <td class="text-end">
                                        @can('admin.health_intake_master.edit')
                                            <form id="{{ $f }}" method="POST" action="{{ route('admin.health-intake-master.update', $i) }}" class="d-inline">@csrf @method('PUT')
                                                <button class="btn btn-sm btn-primary">Save</button>
                                            </form>
                                        @endcan
                                        @can('admin.health_intake_master.delete')
                                            <form method="POST" action="{{ route('admin.health-intake-master.destroy', $i) }}" class="d-inline" onsubmit="return confirm('Delete this entry?')">@csrf @method('DELETE')
                                                <button class="btn btn-sm btn-outline-danger">Delete</button>
                                            </form>
                                        @endcan
                                    </td>
                                @endcanany
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-secondary">No entries yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

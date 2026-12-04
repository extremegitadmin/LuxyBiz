
@extends('admin.layouts.master')
@section('title', 'Customize packages')

@section('content')
    <div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
        <div class="breadcrumb-title">Customize packages</div>
        <div class="ms-auto">
            <div class="btn-group">
                @can('admin.customize.create')
                    <a class="btn btn-primary ms-auto" href="{{ route('admin.customize.create') }}">
                        <i class="bi bi-plus-lg me-1"></i>Add Package
                    </a>
                @endcan
            </div>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger">
            <strong>Please fix the following:</strong>
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @can('admin.insurance.create')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body p-4">                    
                    {{-- <form method="GET" class="row g-3 align-items-end">
                        @csrf
                        <div class="col-12 col-lg-3">
                            <label class="form-label small fw-semibold" for="q">Search Package</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                                <input id="q" name="q" class="form-control" value="{{ request('q') }}" placeholder="Package name or description">
                            </div>
                        </div>                            
                        <div class="col-6 col-lg-3">
                            <label class="form-label small fw-semibold" for="status">Category</label>
                            <select id="category" name="category" class="form-select">
                                <option value="">All categories</option>
                                @foreach ($categories as $c)<option value="{{ $c }}" @selected(request('category') === $c)>{{ $c }}</option>@endforeach
                            </select>
                        </div>
                        <div class="col-6 col-lg-3">
                            <label class="form-label small fw-semibold" for="tour_category_id">Status</label>
                            <select id="status" name="status" class="form-select">
                                <option value="">All</option>
                                <option value="active" @selected(request('status') === 'active')>Visible</option>
                                <option value="inactive" @selected(request('status') === 'inactive')>Hidden</option>
                            </select>
                        </div>                
                        <div class="col-12 col-lg-2 d-flex gap-2">
                            <button class="btn btn-primary">Filter</button>
                            <a href="{{ route('admin.customize.index') }}" class="btn btn-outline-secondary">Reset</a>
                        </div>
                    </form> --}}
                </div>
            </div>
        </div>
    </div>
    @endcan

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <h5 class="mb-4">Customize Packages List</h5>
                    <div class="table-responsive">
                        <table id="example" class="table table-striped table-bordered" style="width:100%">
                            <thead>
                                <tr>
                                    <th class="text-center">#</th>
                                    <th>Package</th>                        
                                    <th>Category</th>
                                    <th>Places</th>
                                    <th>Price range</th>
                                    <th>Order</th>
                                    <th>Status</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($packages as $p)
                                <?php $n=1; ?>
                                <tr>
                                    <td>
                                        {{$n}}
                                    </td>
                                    <td>
                                        <div class="fw-medium">{{ $p->name }}</div>
                                        <div class="small text-secondary">{{ \Illuminate\Support\Str::limit((string) $p->description, 70) }}</div>
                                    </td>
                                    <td><span class="badge text-bg-light border text-uppercase">{{ $p->category }}</span></td>
                                    <td>{{ $p->places_count }}</td>
                                    <td class="text-nowrap">
                                        @if ($p->places_count)
                                            {{ \App\Models\CustomizePackage::money($p->min_price) }}
                                            @if ((float) $p->min_price !== (float) $p->max_price) to {{ \App\Models\CustomizePackage::money($p->max_price) }}@endif
                                        @else<span class="text-secondary">No places</span>@endif
                                    </td>
                                    <td>{{ $p->sort_order }}</td>
                                    <td>@if ($p->is_active)<span class="badge text-bg-success">Visible</span>@else<span class="badge text-bg-secondary">Hidden</span>@endif</td>
                                    <td class="text-end text-nowrap">
                                        @can('admin.customize.edit')
                                            <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.customize.edit', $p) }}">Edit</a>
                                            <form method="POST" action="{{ route('admin.customize.toggle', $p) }}" class="d-inline">
                                                @csrf @method('PATCH')
                                                <button class="btn btn-sm {{ $p->is_active ? 'btn-outline-warning' : 'btn-outline-success' }}">{{ $p->is_active ? 'Hide' : 'Show' }}</button>
                                            </form>
                                        @endcan
                                        @can('admin.customize.create')
                                            <form method="POST" action="{{ route('admin.customize.duplicate', $p) }}" class="d-inline">
                                                @csrf<button class="btn btn-sm btn-outline-secondary" title="Copy this package and its places">Duplicate</button>
                                            </form>
                                        @endcan
                                        @can('admin.customize.delete')
                                            <form method="POST" action="{{ route('admin.customize.destroy', $p) }}" class="d-inline" onsubmit="return confirm('Delete {{ $p->name }} and all its places? This cannot be undone.')">
                                                @csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Delete</button>
                                            </form>
                                        @endcan
                                    </td>
                                </tr>
                                <?php $n++; ?>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
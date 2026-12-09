@extends('admin.layouts.master')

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
    <div class="panel">
        <div class="table-responsive">
            <table class="table table-bordered align-middle">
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
    {{ $subcategories->links() }}
</div>
@endsection

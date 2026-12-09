@extends('admin.layouts.master')

@section('content')
<div class="container-fluid card-body">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="mb-0">Tour categories</h4>
        <a href="{{ route('admin.tour-categories.create') }}" class="btn btn-primary">Add category</a>
    </div>

    @include('admin.tour.partials.alerts')
<div class="panel">
    <div class="table-responsive">
        <table class="table table-bordered align-middle">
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
                                <img src="{{ $category->image_url }}" alt="" class="rounded" style="width:70px;height:50px;object-fit:cover">
                            @else
                                <span class="text-muted small">No image</span>
                            @endif
                        </td>
                        <td>
                            <strong>{{ $category->name }}</strong>
                            @if ($category->short_description)
                                <div class="text-muted small">{{ \Illuminate\Support\Str::limit($category->short_description, 90) }}</div>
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
                                <a href="{{ route('admin.tour-categories.edit', $category) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                                <form method="POST" action="{{ route('admin.tour-categories.destroy', $category) }}" onsubmit="return confirm('Delete this category?')">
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
    {{ $categories->links() }}
</div>
@endsection

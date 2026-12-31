@extends('admin.layouts.master')

@section('content')
<div class="container-fluid">
    <h4 class="mb-3">{{ $category->name }}</h4>
    <div class="card">
        <div class="card-body">
            <dl class="row mb-0">
                <dt class="col-md-3">Slug</dt><dd class="col-md-9"><code>{{ $category->slug }}</code></dd>
                <dt class="col-md-3">Short description</dt><dd class="col-md-9">{{ $category->short_description ?: '-' }}</dd>
                <dt class="col-md-3">Sort order</dt><dd class="col-md-9">{{ $category->sort_order }}</dd>
                <dt class="col-md-3">Status</dt><dd class="col-md-9">{{ $category->status ? 'Active' : 'Inactive' }}</dd>
                <dt class="col-md-3">Image</dt>
                <dd class="col-md-9">
                    @if ($category->image_url)
                        <img src="{{ $category->image_url }}" alt="{{ $category->name }}" class="img-thumbnail" style="max-height:160px">
                    @else
                        -
                    @endif
                </dd>
            </dl>
        </div>
    </div>
    <div class="mt-3 d-flex gap-2">
        @can('admin.tour-categories.edit')
            <a href="{{ route('admin.tour-categories.edit', $category->id) }}" class="btn btn-primary">Edit</a>
        @endcan
        <a href="{{ route('admin.tour-categories.index') }}" class="btn btn-outline-secondary">Back</a>
    </div>
</div>
@endsection

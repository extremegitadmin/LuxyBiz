@extends('admin.layouts.master')

@section('content')
<div class="container-fluid">
    <h4 class="mb-3">Edit category: {{ $category->name }}</h4>
    @include('admin.tour.partials.alerts')

    <form action="{{ route('admin.tour-categories.update', $category->id) }}" method="POST" enctype="multipart/form-data">
        @csrf @method('PUT')
        <div class="card">
            <div class="card-body row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="slug">Slug <span class="text-danger">*</span></label>
                    <input type="text" id="slug" name="slug" maxlength="100" class="form-control @error('slug') is-invalid @enderror"
                           value="{{ old('slug', $category->slug) }}" required>
                    @error('slug') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    <div class="form-text">Changing it changes the page address, so old links stop working.</div>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="sort_order">Sort order <span class="text-danger">*</span></label>
                    <input type="number" min="0" id="sort_order" name="sort_order" class="form-control @error('sort_order') is-invalid @enderror"
                           value="{{ old('sort_order', $category->sort_order) }}" required>
                    @error('sort_order') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    <div class="form-text">Lower numbers show first.</div>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="image">Image</label>
                    <input type="file" id="image" name="image" accept="image/*" class="form-control @error('image') is-invalid @enderror">
                    @error('image') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    @if ($category->image_url)
                        <img src="{{ $category->image_url }}" alt="" class="img-thumbnail mt-2" style="max-height:120px">
                    @endif
                </div>
            </div>
        </div>
        <div class="mt-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary">Save changes</button>
            <a href="{{ route('admin.tour-categories.index') }}" class="btn btn-outline-secondary">Cancel</a>
        </div>
    </form>
</div>
@endsection

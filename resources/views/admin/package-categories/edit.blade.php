
@extends('admin.layouts.master')

@section('content')
<div class="page-wrapper">
    <div class="page-content">
        <h5 class="mb-3">Edit Package Category</h5>

        <div class="card">
            <div class="card-body">
                <form action="{{ route('admin.package-categories.update', $category->id) }}" method="POST">
                    @csrf
                    @method('PUT')

                    <div class="mb-3">
                        <label class="form-label">Category Name</label>
                        <input type="text" name="name" class="form-control"
                               value="{{ old('name', $category->name) }}" required>
                        @error('name') <small class="text-danger">{{ $message }}</small> @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Category Type</label>
                        <select name="category_type" class="form-select" required>
                            <option value="travel" @selected(old('category_type', $category->category_type) == 'travel')>Travel Package</option>
                            <option value="wellness" @selected(old('category_type', $category->category_type) == 'wellness')>Wellness Package</option>
                            <option value="combined" @selected(old('category_type', $category->category_type) == 'combined')>Travel + Wellness Package</option>
                        </select>
                        @error('category_type') <small class="text-danger">{{ $message }}</small> @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Parent Category</label>
                        <select name="parent_id" class="form-select">
                            <option value="">Main Category (No Parent)</option>
                            @foreach($categories as $parent)
                                <option value="{{ $parent->id }}"
                                    @selected(old('parent_id', $category->parent_id) == $parent->id)>
                                    {{ $parent->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('parent_id') <small class="text-danger">{{ $message }}</small> @enderror
                    </div>

                    <button type="submit" class="btn btn-primary">Update Category</button>
                    <a href="{{ route('admin.package-categories.index') }}" class="btn btn-secondary">Cancel</a>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
 
@extends('admin.layouts.master')

@section('content')
<div class="page-wrapper">
    <div class="page-content">

        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h5>Package Options</h5>
                <p class="text-muted mb-0">{{ $tour->title ?? $tour->name ?? 'Tour' }}</p>
            </div>

            <a href="{{ route('admin.tours.package-options.create', $tour->id) }}"
               class="btn btn-primary">
                Add Package Option
            </a>
        </div>

        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif

        <div class="card">
            <div class="card-body table-responsive">
                <table class="table table-bordered align-middle">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Package Name</th>
                            <th>Type</th>
                            <th>Duration</th>
                            <th>Price (INR)</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($tour->packageOptions as $option)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>{{ $option->package_name }}</td>
                                <td>{{ ucfirst($option->package_type) }}</td>
                                <td>{{ $option->duration_label ?? '-' }}</td>
                                <td>₹{{ number_format($option->price_inr, 2) }}</td>
                                <td>
                                    <span class="badge {{ $option->is_active ? 'bg-success' : 'bg-secondary' }}">
                                        {{ $option->is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                                <td>
                                    <a href="{{ route('admin.tours.package-options.edit', [$tour->id, $option->id]) }}"
                                       class="btn btn-sm btn-warning">Edit</a>

                                    <form method="POST"
                                          action="{{ route('admin.tours.package-options.destroy', [$tour->id, $option->id]) }}"
                                          class="d-inline"
                                          onsubmit="return confirm('Delete this package option?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-sm btn-danger">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center">
                                    No package options added yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <a href="{{ route('admin.tours.index') }}" class="btn btn-secondary mt-3">
            Back to Tours
        </a>

    </div>
</div>
@endsection

@extends('admin.layouts.master')

@section('content')
<div class="page-wrapper">
    <div class="page-content">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5>Wellness Duration Management</h5>

            <a href="{{ route('admin.wellness-durations.create') }}"
               class="btn btn-primary">
                Add Duration
            </a>
        </div>

        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif

        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Duration</th>
                                <th>Name</th>
                                <th>Minimum Days</th>
                                <th>Maximum Days</th>
                                <th>Order</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($durations as $duration)
                                <tr>
                                    <td>{{ $durations->firstItem() + $loop->index }}</td>
                                    <td>{{ $duration->duration_label }}</td>
                                    <td>{{ $duration->name }}</td>
                                    <td>{{ $duration->min_days }}</td>
                                    <td>{{ $duration->max_days ?? 'No limit' }}</td>
                                    <td>{{ $duration->sort_order }}</td>
                                    <td>
                                        <span class="badge {{ $duration->is_active ? 'bg-success' : 'bg-secondary' }}">
                                            {{ $duration->is_active ? 'Active' : 'Inactive' }}
                                        </span>
                                    </td>
                                    <td>
                                        <a href="{{ route('admin.wellness-durations.edit', $duration) }}"
                                           class="btn btn-sm btn-warning">
                                            Edit
                                        </a>

                                        <form action="{{ route('admin.wellness-durations.destroy', $duration) }}"
                                              method="POST" class="d-inline"
                                              onsubmit="return confirm('Delete this duration?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-sm btn-danger">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center">
                                        No wellness durations found.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{ $durations->links() }}
            </div>
        </div>
    </div>
</div>
@endsection

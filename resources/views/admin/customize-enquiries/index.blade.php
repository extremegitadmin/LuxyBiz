@extends('admin.layouts.master')
@section('title', 'Customize enquiries')

@section('content')
<div class="card"><div class="card-body">
    <h5 class="mb-3">Customize enquiries</h5>
    <div class="table-responsive">
        <table class="table table-striped table-bordered">
            <thead><tr><th>Reference</th><th>Date</th><th>Name</th><th>Contact</th><th>Package</th><th>Email sent</th><th></th></tr></thead>
            <tbody>
                @forelse ($enquiries as $e)
                    <tr>
                        <td>{{ $e->ref }}</td>
                        <td>{{ $e->created_at->format('d M Y, h:i A') }}</td>
                        <td>{{ $e->name }}</td>
                        <td>{{ $e->email }}<br>{{ $e->phone }}</td>
                        <td>{{ $e->package_name }}</td>
                        <td>{{ $e->emailed_at ? 'Yes' : 'No' }}</td>
                        <td><a class="btn btn-sm btn-outline-primary" href="{{ route('admin.customize.enquiries.show', $e) }}">View</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center">No enquiries yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $enquiries->links('pagination::bootstrap-5') }}
</div></div>
@endsection

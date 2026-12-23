@extends('admin.layouts.master')
@section('title', 'Contact enquiries')

@section('content')
<div class="card"><div class="card-body">
    <h5 class="mb-3">Contact enquiries</h5>
    <div class="table-responsive">
        <table class="table table-striped table-bordered">
            <thead><tr><th>#</th><th>Date</th><th>Name</th><th>Contact</th><th>Interested in</th><th>Email sent</th><th></th></tr></thead>
            <tbody>
                @forelse ($enquiries as $e)
                    <tr>
                        <td>{{ $e->id }}</td>
                        <td>{{ $e->created_at->format('d M Y, h:i A') }}</td>
                        <td>{{ $e->name }}</td>
                        <td>{{ $e->email }}<br>{{ $e->phone }}</td>
                        <td>{{ $e->interest }}</td>
                        <td>{{ $e->emailed_at ? 'Yes' : 'No' }}</td>
                        <td><a class="btn btn-sm btn-outline-primary" href="{{ route('admin.contact.enquiries.show', $e) }}">View</a></td>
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

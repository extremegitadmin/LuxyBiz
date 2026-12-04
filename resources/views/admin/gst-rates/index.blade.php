@extends('admin.layouts.master')
@section('title', 'GST rates')

@section('content')
    <div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
        <div class="breadcrumb-title">GST rates</div>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger"><strong>Please fix the following:</strong>
            <ul class="mb-0">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif

    @if ($todayRate)
        <div class="alert alert-info border-0">GST applied today ({{ $today->format('d M Y') }}): <strong>{{ rtrim(rtrim((string) $todayRate->rate, '0'), '.') }}%</strong></div>
    @else
        <div class="alert alert-danger border-0"><strong>No GST rate covers today ({{ $today->format('d M Y') }}).</strong> Bookings cannot be priced for dates without a rate. Add one below.</div>
    @endif
    @foreach ($gaps as $g)
        <div class="alert alert-warning border-0">No GST rate between <strong>{{ $g['from']->format('d M Y') }}</strong> and <strong>{{ $g['to']->format('d M Y') }}</strong>. Bookings on those days cannot be priced.</div>
    @endforeach

    @can('admin.gst_rates.create')
    <div class="card">
        <div class="card-body p-4">
            <h5 class="mb-1">Add GST rate</h5>
            <div class="text-secondary small mb-3">Each rate applies for a period. Periods cannot overlap, and leaving "Valid to" empty means the rate continues until you change it.</div>
            <form class="row g-3" method="POST" action="{{ route('admin.gst-rates.store') }}">
                @csrf
                <div class="col-md-2"><label class="form-label" for="g-rate">GST %</label>
                    <input id="g-rate" name="rate" type="number" step="0.01" min="0" max="100" class="form-control" required value="{{ old('rate') }}"></div>
                <div class="col-md-3"><label class="form-label" for="g-from">Valid from</label>
                    <input id="g-from" name="valid_from" type="date" class="form-control" required value="{{ old('valid_from') }}"></div>
                <div class="col-md-3"><label class="form-label" for="g-to">Valid to (optional)</label>
                    <input id="g-to" name="valid_to" type="date" class="form-control" value="{{ old('valid_to') }}"></div>
                <div class="col-md-4"><label class="form-label" for="g-note">Note</label>
                    <input id="g-note" name="note" maxlength="255" class="form-control" placeholder="e.g. Govt notification number" value="{{ old('note') }}"></div>
                <div class="col-12"><button class="btn btn-primary px-4">Save</button></div>
            </form>
        </div>
    </div>
    @endcan

    <div class="card">
        <div class="card-body">
            <h5 class="mb-3">GST rate periods</h5>
            <div class="table-responsive">
                <table class="table table-striped table-bordered align-middle" style="width:100%">
                    <thead><tr><th style="width:110px">GST %</th><th>Valid from</th><th>Valid to</th><th>Status</th><th>Note</th>
                        @canany(['admin.gst_rates.edit', 'admin.gst_rates.delete'])<th class="text-end">Actions</th>@endcanany</tr></thead>
                    <tbody>
                    @forelse ($rates as $r)
                        @php $f = 'gst-'.$r->id; $locked = $r->hasStarted(); $status = $r->statusOn($today); @endphp
                        <tr>
                            @can('admin.gst_rates.edit')
                                <td><input form="{{ $f }}" name="rate" type="number" step="0.01" min="0" max="100" class="form-control" value="{{ $r->rate }}" aria-label="GST percent" @readonly($locked)></td>
                                <td><input form="{{ $f }}" name="valid_from" type="date" class="form-control" value="{{ $r->valid_from->toDateString() }}" aria-label="Valid from" @readonly($locked)></td>
                                <td><input form="{{ $f }}" name="valid_to" type="date" class="form-control" value="{{ $r->valid_to?->toDateString() }}" aria-label="Valid to"></td>
                            @else
                                <td>{{ $r->rate }}%</td><td>{{ $r->valid_from->format('d M Y') }}</td><td>{{ $r->valid_to?->format('d M Y') ?? 'Until changed' }}</td>
                            @endcan
                            <td><span class="badge {{ $status === 'Current' ? 'bg-success' : ($status === 'Upcoming' ? 'bg-primary' : 'bg-secondary') }}">{{ $status }}</span>
                                @if ($locked)<div class="small text-secondary">Started: rate and start date are locked</div>@endif</td>
                            @can('admin.gst_rates.edit')
                                <td><input form="{{ $f }}" name="note" maxlength="255" class="form-control" value="{{ $r->note }}" aria-label="Note"></td>
                            @else
                                <td>{{ $r->note }}</td>
                            @endcan
                            @canany(['admin.gst_rates.edit', 'admin.gst_rates.delete'])
                                <td class="text-end text-nowrap">
                                    @can('admin.gst_rates.edit')
                                        <form id="{{ $f }}" method="POST" action="{{ route('admin.gst-rates.update', $r) }}" class="d-inline">@csrf @method('PUT')
                                            <button class="btn btn-sm btn-primary">Save</button></form>
                                    @endcan
                                    @can('admin.gst_rates.delete')
                                        @unless ($locked)
                                            <form method="POST" action="{{ route('admin.gst-rates.destroy', $r) }}" class="d-inline" onsubmit="return confirm('Delete this GST rate?')">@csrf @method('DELETE')
                                                <button class="btn btn-sm btn-outline-danger">Delete</button></form>
                                        @endunless
                                    @endcan
                                </td>
                            @endcanany
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-secondary py-4">No GST rates yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="form-text">To change the rate from a date, first set the end date of the current rate, then add the new rate starting the next day.</div>
        </div>
    </div>
@endsection

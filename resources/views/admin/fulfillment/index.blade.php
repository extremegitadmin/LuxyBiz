@extends('admin.layouts.master')
@section('title', 'Fulfillment Desk')

@section('content')
    <div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
        <div class="breadcrumb-title">Fulfillment Desk</div>
        <div class="ms-auto">
            <div class="btn-group">
                @can('admin.fulfillment.manifest')
                    <a class="btn btn-outline-primary ms-auto" href="{{ route('admin.fulfillment.manifest', ['date' => $date]) }}">
                        <i class="bi bi-printer me-1"></i>Daily manifest
                    </a>
                @endcan
            </div>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger">
            <strong>Please fix the following:</strong>
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body p-4">
                    <form method="GET" action="{{ route('admin.fulfillment.index') }}" class="row g-3 align-items-end">
                        <div class="col-md-3">
                            <label class="form-label">Tour date</label>
                            <input type="date" name="date" value="{{ $date }}" class="form-control">
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary px-4">Show</button>
                        </div>
                        <div class="col-md-7 text-md-end text-secondary">
                            {{ $travelers->pluck('booking_id')->unique()->count() }} bookings,
                            {{ $travelers->count() }} travelers on {{ \Carbon\Carbon::parse($date)->format('d M Y') }}
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    @php
        $canEdit   = auth()->user()->can('admin.fulfillment.edit');
        $canHealth = auth()->user()->can('admin.health.view');
        $cols      = 5 + ($canHealth ? 1 : 0) + ($canEdit ? 1 : 0);
    @endphp

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <h5 class="mb-4">Travelers</h5>
                    <div class="table-responsive">
                        <table id="example" class="table table-striped table-bordered" style="width:100%">
                            <thead>
                                <tr>
                                    <th>Traveler</th>
                                    <th>Booking</th>
                                    <th>Insurance</th>
                                    @if ($canHealth)<th>Medical</th>@endif
                                    <th style="min-width:240px">Arrival details</th>
                                    <th style="min-width:220px">Flag for ground team</th>
                                    @if ($canEdit)<th></th>@endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($travelers as $t)
                                    @php $f = 'tr-' . $t->id; @endphp
                                    <tr>
                                        <td class="fw-medium">{{ $t->full_name }}
                                            <div class="small text-secondary">{{ $t->phone }}</div>
                                        </td>
                                        <td>
                                            @can('admin.bookings.view')
                                                <a href="{{ route('admin.bookings.show', $t->booking_id) }}">{{ $t->booking->reference }}</a>
                                            @else
                                                {{ $t->booking->reference }}
                                            @endcan
                                            <div class="small text-secondary">
                                                Booked {{ \Carbon\Carbon::parse($t->booking->booking_date)->format('d M Y') }}
                                            </div>
                                        </td>
                                        <td>
                                            @if ($t->booking->insurance_selected)
                                                <span class="badge badge-soft-success">Yes</span>
                                            @else
                                                <span class="badge badge-soft-secondary">No</span>
                                            @endif
                                        </td>
                                        @if ($canHealth)
                                            <td>
                                                @if ($t->health_notes)
                                                    <span class="badge badge-soft-danger"><i class="bi bi-heart-pulse me-1"></i>Alert</span>
                                                    <div class="small mt-1" style="max-width:220px">{{ \Illuminate\Support\Str::limit($t->health_notes, 90) }}</div>
                                                @else
                                                    <span class="text-secondary">None</span>
                                                @endif
                                            </td>
                                        @endif
                                        @if ($canEdit)
                                            <td><input form="{{ $f }}" name="arrival_details" value="{{ $t->arrival_details }}" class="form-control form-control-sm" placeholder="Flight, time, airport" aria-label="Arrival details"></td>
                                            <td><input form="{{ $f }}" name="flag_note" value="{{ $t->flag_note }}" class="form-control form-control-sm" placeholder="e.g. needs wheelchair assistance" aria-label="Flag"></td>
                                            <td class="text-end">
                                                <form id="{{ $f }}" method="POST" action="{{ route('admin.fulfillment.traveler', $t) }}">
                                                    @csrf @method('PATCH')
                                                    <button class="btn btn-sm btn-primary">Save</button>
                                                </form>
                                            </td>
                                        @else
                                            <td>{{ $t->arrival_details ?: '-' }}</td>
                                            <td>{{ $t->flag_note ?: '-' }}</td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
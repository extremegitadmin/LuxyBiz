@extends('admin.layouts.master')
@section('title', 'Fulfillment Desk')
<style>
    .print-only { display: none; }

    @media print {
        @page { size: A4 landscape; margin: 10mm; }

        /* Hide everything, then show only the print area */
        body * { visibility: hidden !important; }
        #printArea, #printArea * { visibility: visible !important; }

        #printArea {
            position: absolute;
            left: 0;
            top: 0;
            width: 100%;
            border: 0 !important;
            box-shadow: none !important;
        }

        /* Inside the print area */
        #printArea .no-print { display: none !important; }
        #printArea .print-only { display: inline !important; }
        #printArea .table-responsive { overflow: visible !important; }
        #printArea table { font-size: 12px; width: 100% !important; }
        #printArea thead { display: table-header-group;font-size:14px;!important }
        #printArea tr { page-break-inside: avoid; }
    }

    .fulfillment-summary .summary-line span { margin-right: 24px; color: #6c757d; }
    .fulfillment-summary .summary-line strong { color: #000; }
</style>

@section('content')
    <div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
        <div class="breadcrumb-title">Fulfillment Desk</div>
        <div class="ms-auto">
            <div class="btn-group">
                @can('admin.fulfillment.manifest')
                    <a class="btn btn-outline-primary ms-auto" onclick="window.print()">
                        <i class="bi bi-printer me-1"></i>manifest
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
        $canHealth = auth()->user()->can('admin.health.view');
        $canEdit   = auth()->user()->can('admin.fulfillment.edit');        
        $cols      = 5 + ($canHealth ? 1 : 0) + ($canEdit ? 1 : 0);
    @endphp

    <div class="row">
        <div class="col-12">
            <div class="card" id="printArea">
                <div class="card-body">
                    <div class="fulfillment-summary mb-4">
                        <h5 class="mb-4">Travelers</h5>
                        {{-- <h4 class="mb-1">{{ $tourName ?: 'Fulfillment Desk' }}</h4> --}}
                        <div class="summary-line">
                            <span>Departure <strong>{{ \Carbon\Carbon::parse($date)->format('l, d F Y') }}</strong></span>
                            <span>Travelers <strong>{{ $travelers->count() }}</strong></span>
                            @if ($canHealth)
                                <span>Medical alerts <strong>{{ $bookings->filter(fn ($b) => $b->healthItems->isNotEmpty())->count() }}</strong></span>
                            @endif
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table id="example" class="table table-striped table-bordered" style="width:100%">
                            <thead>
                                <tr>
                                    <th style="font-size:14px;">Tour Package</th>
                                    <th style="font-size:14px;">Travelers</th>
                                    <th style="font-size:14px;">Booking ID</th>
                                    {{-- <th>Insurance</th> --}}
                                    @if ($canHealth)<th style="font-size:14px;">Medical</th>@endif
                                    <th style="font-size:14px;">Arrival details</th>
                                    {{-- <th style="min-width:220px">Flag for ground team</th> --}}
                                    @if ($canEdit)<th class="no-print"></th>@endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($bookings as $booking)
                                    @foreach ($booking->travelers as $t)
                                        @php $f = 'tr-' . $t->id; @endphp
                                        <tr>
                                            <td style="font-size:14px;">{{ $booking->tourPackage?->title ?? $booking->tour?->title ?? '-' }}</td>
                                            <td class="fw-medium">{{ $t->full_name }}
                                                <div class="small text-secondary">{{ $t->phone }}</div>
                                            </td>
                                            <td style="font-size:14px;">
                                                @can('admin.bookings.view')
                                                    <a href="{{ route('admin.bookings.show', $booking->id) }}">{{ $booking->reference }}</a>
                                                @else
                                                    {{ $booking->reference }}
                                                @endcan
                                                @if ($booking->booking_date)
                                                    <div class="small text-secondary">
                                                        Booked {{ \Carbon\Carbon::parse($booking->booking_date)->format('d M Y') }}
                                                    </div>
                                                @endif
                                            </td>
                                            @if ($canHealth)
                                                <td style="max-width:220px;font-size:14px;">
                                                    @forelse ($booking->healthItems as $item)
                                                        <div class="small text-danger">
                                                            <i class="bi bi-heart-pulse me-1"></i>{{ $item->intakeItem?->name ?? $item->name }}
                                                        </div>
                                                    @empty
                                                        <span class="text-secondary">None</span>
                                                    @endforelse
                                                </td>
                                            @endif
                                            @if ($canEdit)
                                                <td style="font-size:14px;">
                                                    <input form="{{ $f }}" name="arrival_details" value="{{ $t->arrival_details }}" class="form-control form-control-sm no-print" placeholder="Flight, time, airport" aria-label="Arrival details">
                                                    <span class="print-only">{{ $t->arrival_details ?: '-' }}</span>
                                                </td>
                                                <td class="text-end no-print"  style="font-size:14px;">
                                                    <form id="{{ $f }}" method="POST" action="{{ route('admin.fulfillment.traveler', $t) }}">
                                                        @csrf @method('PATCH')
                                                        <input type="hidden" name="flag_note" value="{{ $t->flag_note }}">
                                                        <button class="btn btn-sm btn-primary">Save</button>
                                                    </form>
                                                </td>
                                            @else
                                                <td>{{ $t->arrival_details ?: '-' }}</td>
                                            @endif
                                        </tr>
                                    @endforeach
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
@extends('admin.layouts.master')
@section('content')
    <div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
        <div class="breadcrumb-title pe-3">Reports</div>
        <div class="ps-3 text-secondary">Choose a report</div>
    </div>

    @foreach ($areas as $area => $title)
        @if ($groups->has($area))
            <h5 class="fw-semibold mt-4 mb-3">{{ $title }}</h5>
            <div class="row g-3">
                @foreach ($groups[$area] as $report)
                    <div class="col-12 col-md-6 col-xl-4">
                        <a href="{{ route('admin.reports.show', $report->key()) }}" class="card rounded-4 h-100 mb-0 text-reset text-decoration-none">
                            <div class="card-body p-4">
                                <h6 class="fw-semibold mb-1">{{ $report->title() }}</h6>
                                <p class="text-secondary mb-0">{{ $report->description() }}</p>
                            </div>
                        </a>
                    </div>
                @endforeach
            </div>
        @endif
    @endforeach
@endsection

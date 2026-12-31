@extends('admin.layouts.master')
@section('content')
    @php
        $numeric = ['int', 'money', 'percent'];
        $format = function ($value, string $type) {
            if ($value === null || $value === '') {
                return '-';
            }
            return match ($type) {
                'money' => number_format((float) $value, 2),
                'percent' => rtrim(rtrim(number_format((float) $value, 2), '0'), '.') . '%',
                'date' => \Carbon\Carbon::parse($value)->format('d M Y'),
                default => $value,
            };
        };
    @endphp

    <div class="page-breadcrumb d-flex flex-wrap gap-2 align-items-center mb-3 report-noprint">
        <div class="breadcrumb-title pe-3"><a href="{{ route('admin.reports.index') }}">Reports</a></div>
        <div class="ps-3">{{ $report->title() }}</div>
        <div class="ms-auto d-flex gap-2">
            @if ($printing)
                <button type="button" class="btn btn-primary" onclick="window.print()">Print or save as PDF</button>
                <a href="{{ request()->fullUrlWithoutQuery(['print', 'page']) }}" class="btn btn-outline-secondary">Back</a>
            @else
                <a href="{{ request()->fullUrlWithQuery(['print' => 1, 'page' => null]) }}" class="btn btn-outline-secondary">Print view</a>
                @can('admin.reports.export')
                    <a href="{{ route('admin.reports.export', ['report' => $report->key()] + $filters) }}" class="btn btn-outline-primary">Export CSV</a>
                @endcan
            @endif
        </div>
    </div>

    <h4 class="fw-semibold mb-1">{{ $report->title() }}</h4>
    <p class="text-secondary">
        {{ $report->description() }}
        @if ($printing)
            <br>
            @foreach ($report->filters() as $name => $filter)
                @if ($filters[$name] !== '')
                    <span class="me-3">{{ $filter['label'] }}: {{ $filter['type'] === 'select' ? $filter['options'][$filters[$name]] : $format($filters[$name], 'date') }}</span>
                @endif
            @endforeach
        @endif
    </p>

    @if (! $printing && $report->filters())
        <div class="card rounded-4 report-noprint">
            <div class="card-body p-4">
                <form method="GET" action="{{ route('admin.reports.show', $report->key()) }}" class="row g-3 align-items-end">
                    @foreach ($report->filters() as $name => $filter)
                        <div class="col-6 col-lg-2">
                            <label class="form-label" for="f_{{ $name }}">{{ $filter['label'] }}</label>
                            @if ($filter['type'] === 'select')
                                <select id="f_{{ $name }}" name="{{ $name }}" class="form-select">
                                    @foreach ($filter['options'] as $value => $text)
                                        <option value="{{ $value }}" @selected($filters[$name] === (string) $value)>{{ $text }}</option>
                                    @endforeach
                                </select>
                            @else
                                <input type="date" id="f_{{ $name }}" name="{{ $name }}" value="{{ $filters[$name] }}" class="form-control">
                            @endif
                        </div>
                    @endforeach
                    <div class="col-12 col-lg-auto d-flex gap-2">
                        <button type="submit" class="btn btn-primary px-4">Apply</button>
                        <a href="{{ route('admin.reports.show', $report->key()) }}" class="btn btn-outline-secondary">Reset</a>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if (! empty($data['summary']))
        <div class="row g-3 mb-3">
            @foreach ($data['summary'] as $label => $value)
                <div class="col-6 col-xl-3">
                    <div class="card rounded-4 h-100 mb-0">
                        <div class="card-body">
                            <div class="text-secondary small">{{ $label }}</div>
                            <div class="fs-5 fw-semibold">{{ $value }}</div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    @if (! $printing && ! empty($data['chart']) && $data['rows']->sum($data['chart']['value']) > 0)
        <div class="card rounded-4 report-noprint">
            <div class="card-body"><div id="reportChart"></div></div>
        </div>
    @endif

    <div class="card rounded-4">
        <div class="card-body p-4">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 report-table">
                    <thead>
                        <tr>
                            @foreach ($data['columns'] as [$label, $type])
                                <th @class(['text-end' => in_array($type, $numeric)])>{{ $label }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rows as $row)
                            <tr>
                                @foreach ($data['columns'] as $key => [$label, $type])
                                    <td @class(['text-end text-nowrap' => in_array($type, $numeric), 'text-nowrap' => $type === 'date'])>
                                        @if ($loop->first && ! empty($row['_url']) && ! $printing)
                                            <a href="{{ $row['_url'] }}" class="fw-semibold">{{ $format($row[$key] ?? null, $type) }}</a>
                                        @else
                                            {{ $format($row[$key] ?? null, $type) }}
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ count($data['columns']) }}" class="text-center text-secondary py-5">
                                    Nothing to show for these filters. Try a wider date range.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($rows->hasPages())
                <div class="mt-4 report-noprint">{{ $rows->links('pagination::bootstrap-5') }}</div>
            @endif
        </div>
    </div>

    @foreach ($data['notes'] ?? [] as $note)
        <p class="text-secondary small mb-1">{{ $note }}</p>
    @endforeach

    <style>
        @media print {
            @page { size: landscape; margin: 10mm; }
            .sidebar-wrapper, .top-header, .page-footer, .overlay, .report-noprint { display: none !important; }
            .main-wrapper { margin: 0 !important; padding: 0 !important; }
            .report-table { font-size: 10px; }
            .table-responsive { overflow: visible !important; }
        }
    </style>
@endsection

@if (! $printing && ! empty($data['chart']) && $data['rows']->sum($data['chart']['value']) > 0)
    @push('scripts')
        <script>
            (function () {
                const points = @json($data['rows']->take(24)->map(fn ($r) => ['x' => $r[$data['chart']['label']], 'y' => round((float) $r[$data['chart']['value']], 2)])->values());
                new ApexCharts(document.querySelector('#reportChart'), {
                    chart: { type: 'bar', fontFamily: 'inherit', height: 280, toolbar: { show: false }, foreColor: '#8a8f98' },
                    series: [{ name: @json($data['columns'][$data['chart']['value']][0]), data: points }],
                    colors: [getComputedStyle(document.querySelector('.btn-primary') || document.body).backgroundColor],
                    dataLabels: { enabled: false },
                    plotOptions: { bar: { borderRadius: 4, columnWidth: '45%' } },
                    yaxis: { labels: { formatter: v => v.toLocaleString('en-IN') } }
                }).render();
            })();
        </script>
    @endpush
@endif

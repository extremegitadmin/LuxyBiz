<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Reports\Report;
use App\Services\Reports\ReportRegistry;
use App\Support\SafeAudit;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class ReportController extends Controller
{
    public function __construct(private ReportRegistry $registry) {}

    public function index(Request $request)
    {
        $reports = $this->registry->for($request->user());
        abort_if($reports->isEmpty(), 403, 'Your role does not have permission to open any report.');

        return view('admin.reports.index', ['groups' => $reports->groupBy(fn (Report $r) => $r->area()), 'areas' => ReportRegistry::AREAS]);
    }

    public function show(Request $request, string $report)
    {
        $report = $this->authorised($request, $report);
        $filters = $this->filters($request, $report);
        $data = $report->build($filters);

        $printing = $request->boolean('print');
        $perPage = $printing ? max(1, $data['rows']->count()) : (int) config('reports.per_page', 25);
        $page = $printing ? 1 : LengthAwarePaginator::resolveCurrentPage();
        $rows = new LengthAwarePaginator($data['rows']->forPage($page, $perPage)->values(), $data['rows']->count(), $perPage, $page, [
            'path' => $request->url(), 'query' => $request->query(),
        ]);

        return view('admin.reports.show', compact('report', 'filters', 'data', 'rows', 'printing'));
    }

    /** CSV of every row (not just the page on screen). Every export is logged. */
    public function export(Request $request, string $report)
    {
        $report = $this->authorised($request, $report);
        $filters = $this->filters($request, $report);
        $data = $report->build($filters);
        SafeAudit::log('report.exported', $report->title() . ' exported', ['report' => $report->key(), 'filters' => $filters]);

        return response()->streamDownload(function () use ($data) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // so Excel reads names correctly
            fputcsv($out, array_column($data['columns'], 0), escape: '');
            foreach ($data['rows'] as $row) {
                $line = [];
                foreach ($data['columns'] as $key => [, $type]) {
                    $value = $row[$key] ?? null;
                    if ($type === 'money' && $value !== null) {
                        $value = number_format((float) $value, 2, '.', '');
                    } elseif (is_string($value) && $value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
                        $value = "'" . $value; // stop spreadsheet formula injection
                    }
                    $line[] = $value;
                }
                fputcsv($out, $line, escape: '');
            }
            fclose($out);
        }, $report->key() . '-' . CarbonImmutable::now(config('reports.timezone'))->format('Ymd-His') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function authorised(Request $request, string $key): Report
    {
        $report = $this->registry->find($key);
        abort_if(! $report, 404);
        abort_unless($request->user()->can($report->permission()), 403, 'Your role does not have permission to open this report.');

        return $report;
    }

    /** Only known filters; bad dates and unknown choices fall back to the default. */
    private function filters(Request $request, Report $report): array
    {
        $values = [];
        foreach ($report->filters() as $name => $filter) {
            $default = (string) ($filter['default'] ?? '');
            $value = $request->query($name, $request->has($name) ? '' : $default); // an emptied box arrives as null
            $value = is_string($value) ? trim($value) : '';

            if ($filter['type'] === 'date' && $value !== '') {
                $ok = preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
                $value = $ok ? $value : $default;
            }
            if ($filter['type'] === 'select' && ! array_key_exists($value, $filter['options'])) {
                $value = $default;
            }
            $values[$name] = $value;
        }

        return $values;
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GstRate;
use App\Services\Masters\GstRateService;
use App\Support\SafeAudit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class GstRateController extends Controller
{
    public function __construct(private GstRateService $service)
    {
    }

    public function index()
    {
        $today = now()->startOfDay();

        return view('admin.gst-rates.index', [
            'rates' => GstRate::orderBy('valid_from')->get(),
            'today' => $today,
            'todayRate' => $this->service->rateOn($today),
            'gaps' => $this->service->gaps(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $this->assertNoOverlap($data['valid_from'], $data['valid_to'] ?? null, null);

        $rate = GstRate::create($data + ['created_by' => $request->user()?->id]);
        SafeAudit::log('gst_rate.created', 'GST rate added', $this->props($rate));

        return back()->with('success', 'GST rate added.');
    }

    public function update(Request $request, GstRate $gstRate): RedirectResponse
    {
        if ($gstRate->hasStarted()) {
            // Locked: the rate and start date stay as they were; only the end date and note can change.
            $data = $request->validate([
                'valid_to' => ['nullable', 'date', 'after_or_equal:' . $gstRate->valid_from->toDateString()],
                'note' => ['nullable', 'string', 'max:255'],
            ]);
            $new = isset($data['valid_to']) ? Carbon::parse($data['valid_to'])->startOfDay() : null;
            $changed = ($new?->toDateString()) !== ($gstRate->valid_to?->toDateString());
            if ($changed && $new !== null && $new->lt(now()->startOfDay())) {
                throw ValidationException::withMessages([
                    'valid_to' => 'This rate has already started. The end date cannot be moved before today.',
                ]);
            }
            $data['valid_from'] = $gstRate->valid_from->toDateString();
        } else {
            $data = $this->validated($request);
        }

        $this->assertNoOverlap($data['valid_from'], $data['valid_to'] ?? null, $gstRate->id);

        $gstRate->update($data);
        SafeAudit::log('gst_rate.updated', 'GST rate changed', $this->props($gstRate));

        return back()->with('success', 'GST rate saved.');
    }

    public function destroy(GstRate $gstRate): RedirectResponse
    {
        if ($gstRate->hasStarted()) {
            return back()->withErrors(['delete' => 'This rate has already started and may have been used on bookings. Set an end date instead of deleting it.']);
        }

        SafeAudit::log('gst_rate.deleted', 'GST rate deleted', $this->props($gstRate));
        $gstRate->delete();

        return back()->with('success', 'GST rate deleted.');
    }

    /** @return array{rate: string, valid_from: string, valid_to: ?string, note: ?string} */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'rate' => ['required', 'numeric', 'min:0', 'max:100', 'regex:/^\d{1,3}(\.\d{1,2})?$/'],
            'valid_from' => ['required', 'date'],
            'valid_to' => ['nullable', 'date', 'after_or_equal:valid_from'],
            'note' => ['nullable', 'string', 'max:255'],
        ], [
            'rate.regex' => 'The GST rate can have at most 2 decimals.',
            'valid_to.after_or_equal' => 'The end date cannot be before the start date.',
        ]);
        $data['valid_from'] = Carbon::parse($data['valid_from'])->toDateString();
        $data['valid_to'] = ! empty($data['valid_to']) ? Carbon::parse($data['valid_to'])->toDateString() : null;

        return $data;
    }

    private function assertNoOverlap(string $from, ?string $to, ?int $ignoreId): void
    {
        $clash = $this->service->overlapping($from, $to, $ignoreId)->first();
        if ($clash === null) {
            return;
        }

        $period = $clash->valid_from->format('d M Y') . ' to ' . ($clash->valid_to?->format('d M Y') ?? 'until changed');
        throw ValidationException::withMessages([
            'valid_from' => "These dates overlap an existing GST rate ({$clash->rate}%, {$period}). "
                . 'Each day can have only one rate: set the end date of that rate first, or choose other dates.',
        ]);
    }

    /** @return array<string, mixed> */
    private function props(GstRate $r): array
    {
        return ['id' => $r->id, 'rate' => (string) $r->rate, 'valid_from' => $r->valid_from?->toDateString(), 'valid_to' => $r->valid_to?->toDateString()];
    }
}

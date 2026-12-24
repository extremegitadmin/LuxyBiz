<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HealthIntakeItem;
use App\Support\SafeAudit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Health & intake master: a list of entries (add, edit, delete). They fill the dropdown on the booking page. */
class HealthIntakeMasterController extends Controller
{
    public function index()
    {
        return view('admin.health-intake-master.index', ['items' => HealthIntakeItem::query()->ordered()->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request, null);
        $item = HealthIntakeItem::create($data + ['sort_order' => $data['sort_order'] ?? ((int) HealthIntakeItem::max('sort_order') + 10)]);
        SafeAudit::log('health_intake_item.created', 'Health & intake entry added', ['id' => $item->id]);

        return back()->with('success', 'Entry added.');
    }

    public function update(Request $request, HealthIntakeItem $item): RedirectResponse
    {
        $item->update($this->validated($request, $item) + ['sort_order' => $request->integer('sort_order')]);
        SafeAudit::log('health_intake_item.updated', 'Health & intake entry changed', ['id' => $item->id]);

        return back()->with('success', 'Entry saved.');
    }

    public function destroy(HealthIntakeItem $item): RedirectResponse
    {
        SafeAudit::log('health_intake_item.deleted', 'Health & intake entry deleted', ['id' => $item->id]);
        $item->delete();

        return back()->with('success', 'Entry deleted.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?HealthIntakeItem $existing): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150', function ($attr, $value, $fail) use ($existing) {
                $taken = HealthIntakeItem::query()->whereRaw('LOWER(name) = ?', [mb_strtolower(trim((string) $value))])
                    ->when($existing, fn ($q) => $q->where('id', '!=', $existing->id))->exists();
                if ($taken) {
                    $fail('This entry already exists.');
                }
            }],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65000'],
        ]);
        $data['name'] = trim(strip_tags($data['name']));
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}

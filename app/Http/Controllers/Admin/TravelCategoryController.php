<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TravelCategory;
use App\Support\SafeAudit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TravelCategoryController extends Controller
{
    public function index()
    {
        return view('admin.travel-categories.index', ['categories' => TravelCategory::orderBy('members_included')->orderBy('id')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $c = TravelCategory::create($this->validated($request, null));
        SafeAudit::log('travel_category.created', 'Travel category added', ['id' => $c->id, 'name' => $c->name]);

        return back()->with('success', 'Travel category added.');
    }

    public function update(Request $request, TravelCategory $travelCategory): RedirectResponse
    {
        $travelCategory->update($this->validated($request, $travelCategory));
        SafeAudit::log('travel_category.updated', 'Travel category changed', ['id' => $travelCategory->id, 'name' => $travelCategory->name]);

        return back()->with('success', 'Travel category saved.');
    }

    public function destroy(TravelCategory $travelCategory): RedirectResponse
    {
        SafeAudit::log('travel_category.deleted', 'Travel category deleted', ['id' => $travelCategory->id, 'name' => $travelCategory->name]);
        $travelCategory->delete();

        return back()->with('success', 'Travel category deleted.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?TravelCategory $existing): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:80', function ($attr, $value, $fail) use ($existing) {
                $taken = TravelCategory::query()->whereRaw('LOWER(name) = ?', [mb_strtolower(trim((string) $value))])
                    ->when($existing, fn ($q) => $q->where('id', '!=', $existing->id))->exists();
                if ($taken) {
                    $fail('There is already a travel category with this name.');
                }
            }],
            'members_included' => ['required', 'integer', 'min:1', 'max:100'],
        ]);
    }
}

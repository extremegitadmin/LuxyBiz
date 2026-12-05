<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WellnessDuration;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class WellnessDurationController extends Controller
{
    public function index()
    {
        $durations = WellnessDuration::orderBy('sort_order')
            ->orderBy('min_days')
            ->paginate(15);

        return view('admin.wellness-durations.index', compact('durations'));
    }

    public function create()
    {
        return view('admin.wellness-durations.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'duration_label' => 'required|string|max:50|unique:wellness_durations,duration_label',
            'name' => 'required|string|max:100',
            'min_days' => 'required|integer|min:1',
            'max_days' => 'nullable|integer|gte:min_days',
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
        ]);

        $data['sort_order'] = $data['sort_order'] ?? 0;
        $data['is_active'] = $request->boolean('is_active');

        WellnessDuration::create($data);

        return redirect()
            ->route('admin.wellness-durations.index')
            ->with('success', 'Wellness duration created successfully.');
    }

    public function edit(WellnessDuration $wellness_duration)
    {
        return view('admin.wellness-durations.edit', [
            'duration' => $wellness_duration,
        ]);
    }

    public function update(Request $request, WellnessDuration $wellness_duration)
    {
        $data = $request->validate([
            'duration_label' => [
                'required',
                'string',
                'max:50',
                Rule::unique('wellness_durations', 'duration_label')
                    ->ignore($wellness_duration->id),
            ],
            'name' => 'required|string|max:100',
            'min_days' => 'required|integer|min:1',
            'max_days' => 'nullable|integer|gte:min_days',
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
        ]);

        $data['sort_order'] = $data['sort_order'] ?? 0;
        $data['is_active'] = $request->boolean('is_active');

        $wellness_duration->update($data);

        return redirect()
            ->route('admin.wellness-durations.index')
            ->with('success', 'Wellness duration updated successfully.');
    }

    public function destroy(WellnessDuration $wellness_duration)
    {
        if ($wellness_duration->packages()->exists()) {
            return back()->with(
                'error',
                'This duration is already used by packages. Deactivate it instead.'
            );
        }

        $wellness_duration->delete();

        return back()->with('success', 'Wellness duration deleted successfully.');
    }
}

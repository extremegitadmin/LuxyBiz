<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tour;
use App\Models\TourPackageOption;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class TourPackageOptionController extends Controller
{
    public function overview()
{
    $tours = \App\Models\Tour::orderBy('title')->get();

    return view('admin.tour-package-options.overview', compact('tours'));
}
    public function index($tourId)
    {
        $tour = Tour::with('packageOptions')->findOrFail($tourId);

        return view('admin.tour-package-options.index', compact('tour'));
    }

    public function create($tourId)
    {
        $tour = Tour::findOrFail($tourId);

        return view('admin.tour-package-options.create', compact('tour'));
    }

    public function store(Request $request, $tourId)
    {
        $tour = Tour::findOrFail($tourId);

        $validated = $request->validate([
            'package_type' => [
                'required',
                Rule::in(['travel', 'wellness', 'combined']),
            ],
            'package_name' => ['required', 'string', 'max:100'],
            'duration_label' => ['nullable', 'string', 'max:50'],
            'price_inr' => ['required', 'numeric', 'min:0'],
            'description' => ['nullable', 'string'],
            'highlights' => ['nullable', 'string'],
            'inclusions' => ['nullable', 'string'],
            'exclusions' => ['nullable', 'string'],

            'days' => ['nullable', 'array'],
            'days.*.day_number' => ['required_with:days', 'integer', 'min:1'],
            'days.*.title' => ['required_with:days', 'string', 'max:255'],
            'days.*.description' => ['nullable', 'string'],
            'days.*.activities' => ['nullable', 'string'],
            'days.*.meals' => ['nullable', 'string'],
            'days.*.stay' => ['nullable', 'string'],

            'seasons' => ['nullable', 'array'],
            'seasons.*.season_name' => ['required_with:seasons', 'string', 'max:255'],
            'seasons.*.start_date' => ['required_with:seasons', 'date'],
            'seasons.*.end_date' => ['required_with:seasons', 'date', 'after_or_equal:seasons.*.start_date'],
            'seasons.*.price_inr' => ['required_with:seasons', 'numeric', 'min:0'],
        ]);

        DB::transaction(function () use ($tour, $validated) {

            $option = $tour->packageOptions()->create([
                'package_type' => $validated['package_type'],
                'package_name' => $validated['package_name'],
                'duration_label' => $validated['duration_label'] ?? null,
                'price_inr' => $validated['price_inr'],
                'description' => $validated['description'] ?? null,
                'highlights' => $validated['highlights'] ?? null,
                'inclusions' => $validated['inclusions'] ?? null,
                'exclusions' => $validated['exclusions'] ?? null,
            ]);

            foreach ($validated['days'] ?? [] as $day) {
                $option->days()->create($day);
            }

            foreach ($validated['seasons'] ?? [] as $season) {
                $option->seasons()->create($season);
            }
        });

        return redirect()
            ->route('admin.tours.package-options.index', $tour->id)
            ->with('success', 'Package option created successfully.');
    }

    public function edit($tourId, $optionId)
    {
        $tour = Tour::findOrFail($tourId);

        $option = $tour->packageOptions()
            ->with(['days', 'seasons'])
            ->findOrFail($optionId);

        return view('admin.tour-package-options.edit', compact(
            'tour',
            'option'
        ));
    }

    public function update(Request $request, $tourId, $optionId)
    {
        $tour = Tour::findOrFail($tourId);

        $option = $tour->packageOptions()->findOrFail($optionId);

        $validated = $request->validate([
            'package_type' => [
                'required',
                Rule::in(['travel', 'wellness', 'combined']),
            ],
            'package_name' => ['required', 'string', 'max:100'],
            'duration_label' => ['nullable', 'string', 'max:50'],
            'price_inr' => ['required', 'numeric', 'min:0'],
            'description' => ['nullable', 'string'],
            'highlights' => ['nullable', 'string'],
            'inclusions' => ['nullable', 'string'],
            'exclusions' => ['nullable', 'string'],

            'days' => ['nullable', 'array'],
            'days.*.day_number' => ['required_with:days', 'integer', 'min:1'],
            'days.*.title' => ['required_with:days', 'string', 'max:255'],
            'days.*.description' => ['nullable', 'string'],
            'days.*.activities' => ['nullable', 'string'],
            'days.*.meals' => ['nullable', 'string'],
            'days.*.stay' => ['nullable', 'string'],

            'seasons' => ['nullable', 'array'],
            'seasons.*.season_name' => ['required_with:seasons', 'string', 'max:255'],
            'seasons.*.start_date' => ['required_with:seasons', 'date'],
            'seasons.*.end_date' => ['required_with:seasons', 'date', 'after_or_equal:seasons.*.start_date'],
            'seasons.*.price_inr' => ['required_with:seasons', 'numeric', 'min:0'],
        ]);

        DB::transaction(function () use ($option, $validated) {

            $option->update([
                'package_type' => $validated['package_type'],
                'package_name' => $validated['package_name'],
                'duration_label' => $validated['duration_label'] ?? null,
                'price_inr' => $validated['price_inr'],
                'description' => $validated['description'] ?? null,
                'highlights' => $validated['highlights'] ?? null,
                'inclusions' => $validated['inclusions'] ?? null,
                'exclusions' => $validated['exclusions'] ?? null,
            ]);

            $option->days()->delete();

            foreach ($validated['days'] ?? [] as $day) {
                $option->days()->create($day);
            }

            $option->seasons()->delete();

            foreach ($validated['seasons'] ?? [] as $season) {
                $option->seasons()->create($season);
            }
        });

        return redirect()
            ->route('admin.tours.package-options.index', $tour->id)
            ->with('success', 'Package option updated successfully.');
    }

    public function destroy($tourId, $optionId)
    {
        $tour = Tour::findOrFail($tourId);

        $option = $tour->packageOptions()->findOrFail($optionId);

        $option->delete();

        return redirect()
            ->route('admin.tours.package-options.index', $tour->id)
            ->with('success', 'Package option deleted successfully.');
    }
}
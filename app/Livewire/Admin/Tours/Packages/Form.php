<?php

namespace App\Livewire\Admin\Tours\Packages;

use App\Models\Tour;
use App\Models\TourPackage;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class Form extends Component
{
    public Tour $tour;
    public ?TourPackage $package = null;

    // Package details
    public string $name = 'Silver';
    public $price = 0;
    public $description = '';
    public $inclusions = '';
    public $exclusions = '';
    public int $sort_order = 0;
    public bool $is_active = true;

    // Itinerary
    public array $days = [];

    // Seasonal pricing
    public array $seasons = [];

    public function mount(Tour $tour, ?TourPackage $package = null): void
    {
        $this->tour = $tour;

        if ($package) {
            abort_unless($package->tour_id === $tour->id, 404);

            $this->package = $package;

            // Load package details
            $this->name = $package->name;
            $this->price = $package->price;
            $this->description = $package->description ?? '';
            $this->inclusions = $package->inclusions ?? '';
            $this->exclusions = $package->exclusions ?? '';
            $this->sort_order = $package->sort_order;
            $this->is_active = $package->is_active;

            // Load itinerary days
            $this->days = $package->days()
                ->orderBy('day_number')
                ->get()
                ->map(fn ($day) => [
                    'day_number' => $day->day_number,
                    'title' => $day->title,
                    'description' => $day->description ?? '',
                    'activities' => $day->activities ?? '',
                    'meals' => $day->meals ?? '',
                    'stay' => $day->stay ?? '',
                ])
                ->toArray();

            // Load seasonal pricing
            $this->seasons = $package->seasons()
                ->get()
                ->map(fn ($season) => [
                    'season_name' => $season->season_name,
                    'start_date' => $season->start_date->format('Y-m-d'),
                    'end_date' => $season->end_date->format('Y-m-d'),
                    'price' => $season->price,
                ])
                ->toArray();
        }
    }

    // Add itinerary day
    public function addDay(): void
    {
        $this->days[] = [
            'day_number' => count($this->days) + 1,
            'title' => '',
            'description' => '',
            'activities' => '',
            'meals' => '',
            'stay' => '',
        ];
    }

    // Remove itinerary day
    public function removeDay(int $index): void
    {
        unset($this->days[$index]);

        $this->days = array_values($this->days);

        foreach ($this->days as $key => &$day) {
            $day['day_number'] = $key + 1;
        }

        unset($day);
    }

    // Add seasonal price
    public function addSeason(): void
    {
        $this->seasons[] = [
            'season_name' => '',
            'start_date' => '',
            'end_date' => '',
            'price' => '',
        ];
    }

    // Remove seasonal price
    public function removeSeason(int $index): void
    {
        unset($this->seasons[$index]);

        $this->seasons = array_values($this->seasons);
    }

    // Save package, itinerary and seasonal pricing
    public function save()
    {
        $validated = $this->validate([
            // Package details
            'name' => [
                'required',
                'string',
                Rule::in(['Silver', 'Gold', 'Platinum']),
                Rule::unique('tour_packages', 'name')
                    ->where(fn ($query) => $query->where('tour_id', $this->tour->id))
                    ->ignore($this->package?->id),
            ],

            'price' => [
                'required',
                'numeric',
                'min:0',
                'max:99999999.99',
            ],

            'description' => ['nullable', 'string'],
            'inclusions' => ['nullable', 'string'],
            'exclusions' => ['nullable', 'string'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['boolean'],

            // Itinerary validation
            'days' => ['array'],
            'days.*.day_number' => [
                'required',
                'integer',
                'min:1',
                'distinct',
            ],
            'days.*.title' => [
                'required',
                'string',
                'max:160',
            ],
            'days.*.description' => ['nullable', 'string'],
            'days.*.activities' => ['nullable', 'string'],
            'days.*.meals' => ['nullable', 'string', 'max:120'],
            'days.*.stay' => ['nullable', 'string', 'max:160'],

            // Seasonal pricing validation
            'seasons' => ['nullable', 'array'],
            'seasons.*.season_name' => [
                'required',
                'string',
                'max:100',
            ],
            'seasons.*.start_date' => [
                'required',
                'date',
            ],
            'seasons.*.end_date' => [
                'required',
                'date',
                'after_or_equal:seasons.*.start_date',
            ],
            'seasons.*.price' => [
                'required',
                'numeric',
                'min:0',
                'max:99999999.99',
            ],
        ]);

        // Check overlapping seasonal date ranges
        $seasons = $validated['seasons'] ?? [];

        foreach ($seasons as $i => $season) {

            foreach ($seasons as $j => $other) {

                if ($j <= $i) {
                    continue;
                }

                if (
                    $season['start_date'] <= $other['end_date'] &&
                    $season['end_date'] >= $other['start_date']
                ) {
                    throw ValidationException::withMessages([
                        "seasons.$j.start_date" =>
                            'This season overlaps with another season.',
                    ]);
                }
            }
        }

        // Save everything in one database transaction
        DB::transaction(function () use ($validated, $seasons) {

            $packageData = [
                'name' => $validated['name'],
                'price' => $validated['price'],
                'description' => $validated['description'] ?? null,
                'inclusions' => $validated['inclusions'] ?? null,
                'exclusions' => $validated['exclusions'] ?? null,
                'sort_order' => $validated['sort_order'] ?? 0,
                'is_active' => $validated['is_active'] ?? false,
            ];

            if ($this->package) {

                // Update existing package
                $this->package->update($packageData);

                $package = $this->package;

                // Replace existing itinerary days
                $package->days()->delete();

            } else {

                // Create new package
                $package = $this->tour->packages()->create($packageData);
            }

            // Save itinerary days
            if (!empty($validated['days'])) {
                $package->days()->createMany($validated['days']);
            }

            // Replace existing seasonal pricing
            $package->seasons()->delete();

            // Save seasonal pricing
            if (!empty($seasons)) {
                $package->seasons()->createMany($seasons);
            }
        });

        session()->flash(
            'success',
            $this->package
                ? 'Tour package updated successfully.'
                : 'Tour package created successfully.'
        );

        return redirect()->route(
            'admin.tours.packages.index',
            $this->tour->id
        );
    }

    public function render()
    {
        return view('livewire.admin.tours.packages.form')
            ->extends('admin.layouts.master')
            ->section('content');
    }
}

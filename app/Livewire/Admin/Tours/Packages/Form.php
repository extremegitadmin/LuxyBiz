<?php

namespace App\Livewire\Admin\Tours\Packages;

use App\Models\Tour;
use App\Models\TourPackage;
use App\Models\WellnessDuration;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class Form extends Component
{
    public Tour $tour;

    public ?TourPackage $package = null;

    public string $package_type = 'travel';

    public string $travel_tier = 'Silver';

    public ?int $wellness_duration_id = null;

    public string $duration_label = '';

    public $price = 0;

    public $description = '';

    public $inclusions = '';

    public $exclusions = '';

    public bool $override_itinerary = false;

    public bool $override_inclusions = false;

    public bool $override_exclusions = false;

    public int $sort_order = 0;

    public bool $is_active = true;

    public array $days = [];

    public array $seasons = [];

    public const TIERS = [
        'Silver',
        'Gold',
        'Platinum',
    ];

    /*
    |--------------------------------------------------------------------------
    | Mount
    |--------------------------------------------------------------------------
    */

    public function mount(Tour $tour, ?TourPackage $package = null): void
    {
        $this->tour = $tour;

        $this->package_type = $tour->package_type ?: 'travel';

        if (!$package) {
            return;
        }

        abort_unless(
            (int) $package->tour_id === (int) $tour->id,
            404
        );

        $this->package = $package;

        $this->travel_tier = $package->travel_tier ?: 'Silver';

        $this->wellness_duration_id = $package->wellness_duration_id
            ? (int) $package->wellness_duration_id
            : null;

        /*
         * Compatibility with packages created before
         * wellness_duration_id was introduced.
         */
        if (!$this->wellness_duration_id && $package->wellness_duration) {
            $legacyDays = (int) $package->wellness_duration;

            $this->wellness_duration_id = WellnessDuration::where(
                'min_days',
                $legacyDays
            )->value('id');

            if ($this->wellness_duration_id) {
                $this->wellness_duration_id = (int) $this->wellness_duration_id;
            }
        }

        $this->updateDurationLabel();

        $this->price = $package->price;

        $this->description = $package->description ?? '';

        $this->inclusions = $package->inclusions ?? '';

        $this->exclusions = $package->exclusions ?? '';

        $this->override_itinerary = (bool) $package->override_itinerary;

        $this->override_inclusions = (bool) $package->override_inclusions;

        $this->override_exclusions = (bool) $package->override_exclusions;

        $this->sort_order = (int) $package->sort_order;

        $this->is_active = (bool) $package->is_active;

        $this->days = $package->days->map(fn ($day) => [
            'day_number' => $day->day_number,
            'title' => $day->title,
            'description' => $day->description ?? '',
            'activities' => $day->activities ?? '',
            'meals' => $day->meals ?? '',
            'stay' => $day->stay ?? '',
        ])->toArray();

        $this->seasons = $package->seasons->map(fn ($season) => [
            'season_name' => $season->season_name,
            'start_date' => $season->start_date?->format('Y-m-d'),
            'end_date' => $season->end_date?->format('Y-m-d'),
            'price' => $season->price,
        ])->toArray();
    }

    /*
    |--------------------------------------------------------------------------
    | Wellness Duration
    |--------------------------------------------------------------------------
    */

    public function updatedWellnessDurationId($value): void
    {
        $this->wellness_duration_id = $value ? (int) $value : null;

        $this->updateDurationLabel();
    }

    private function updateDurationLabel(): void
    {
        $duration = $this->selectedWellnessDuration();

        $this->duration_label = $duration
            ? $duration->duration_label . ' - ' . $duration->name
            : '';
    }

    private function selectedWellnessDuration(): ?WellnessDuration
    {
        if (!$this->wellness_duration_id) {
            return null;
        }

        return WellnessDuration::find($this->wellness_duration_id);
    }

    /*
    |--------------------------------------------------------------------------
    | Itinerary Days
    |--------------------------------------------------------------------------
    */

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

    public function removeDay(int $index): void
    {
        unset($this->days[$index]);

        $this->days = array_values($this->days);

        foreach ($this->days as $i => &$day) {
            $day['day_number'] = $i + 1;
        }

        unset($day);
    }

    /*
    |--------------------------------------------------------------------------
    | Seasonal Prices
    |--------------------------------------------------------------------------
    */

    public function addSeason(): void
    {
        $this->seasons[] = [
            'season_name' => '',
            'start_date' => '',
            'end_date' => '',
            'price' => '',
        ];
    }

    public function removeSeason(int $index): void
    {
        unset($this->seasons[$index]);

        $this->seasons = array_values($this->seasons);
    }

    /*
    |--------------------------------------------------------------------------
    | Package Name
    |--------------------------------------------------------------------------
    */

    private function packageName(): string
    {
        return match ($this->package_type) {
            'travel' => $this->travel_tier,

            'wellness' => $this->duration_label,

            'combined' => $this->travel_tier . ' + ' . $this->duration_label,

            default => '',
        };
    }

    /*
    |--------------------------------------------------------------------------
    | Save Package
    |--------------------------------------------------------------------------
    */

    public function save()
    {
        $currentDurationId = $this->package?->wellness_duration_id;

        $this->validate([
            'package_type' => [
                'required',
                Rule::in([
                    $this->tour->package_type ?: 'travel',
                ]),
            ],

            'travel_tier' => [
                Rule::requiredIf(
                    in_array($this->package_type, ['travel', 'combined'], true)
                ),
                'nullable',
                Rule::in(self::TIERS),
            ],

            'wellness_duration_id' => [
                Rule::requiredIf(
                    in_array($this->package_type, ['wellness', 'combined'], true)
                ),
                'nullable',
                Rule::exists('wellness_durations', 'id')
                    ->where(function ($query) use ($currentDurationId) {
                        $query->where(function ($subQuery) use ($currentDurationId) {
                            $subQuery->where('is_active', true);

                            if ($currentDurationId) {
                                $subQuery->orWhere('id', $currentDurationId);
                            }
                        });
                    }),
            ],

            'price' => [
                'required',
                'numeric',
                'min:0',
                'max:999999999.99',
            ],

            'description' => ['nullable', 'string'],

            'inclusions' => ['nullable', 'string'],

            'exclusions' => ['nullable', 'string'],

            'override_itinerary' => ['boolean'],

            'override_inclusions' => ['boolean'],

            'override_exclusions' => ['boolean'],

            'sort_order' => ['integer', 'min:0'],

            'is_active' => ['boolean'],

            'days' => ['array'],

            'days.*.day_number' => [
                'required',
                'integer',
                'min:1',
            ],

            'days.*.title' => [
                'required',
                'string',
                'max:160',
            ],

            'days.*.description' => ['nullable', 'string'],

            'days.*.activities' => ['nullable', 'string'],

            'days.*.meals' => [
                'nullable',
                'string',
                'max:120',
            ],

            'days.*.stay' => [
                'nullable',
                'string',
                'max:160',
            ],

            'seasons' => ['array'],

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
            ],

            'seasons.*.price' => [
                'required',
                'numeric',
                'min:0',
                'max:999999999.99',
            ],
        ]);

        /*
         * Check package itinerary override.
         */

        if ($this->override_itinerary && count($this->days) === 0) {
            throw ValidationException::withMessages([
                'days' => 'Add at least one itinerary day when package itinerary override is enabled.',
            ]);
        }

        /*
         * Check seasonal date ranges.
         */

        foreach ($this->seasons as $i => $season) {
            if ($season['end_date'] < $season['start_date']) {
                throw ValidationException::withMessages([
                    "seasons.$i.end_date" => 'End date must be on or after start date.',
                ]);
            }

            foreach ($this->seasons as $j => $other) {
                if ($j <= $i) {
                    continue;
                }

                if (
                    $season['start_date'] <= $other['end_date']
                    && $season['end_date'] >= $other['start_date']
                ) {
                    throw ValidationException::withMessages([
                        "seasons.$j.start_date" => 'This date range overlaps another season.',
                    ]);
                }
            }
        }

        /*
         * Resolve selected package options.
         */

        $type = $this->package_type;

        $tier = in_array($type, ['travel', 'combined'], true)
            ? $this->travel_tier
            : null;

        $duration = in_array($type, ['wellness', 'combined'], true)
            ? $this->selectedWellnessDuration()
            : null;

        if (
            in_array($type, ['wellness', 'combined'], true)
            && !$duration
        ) {
            throw ValidationException::withMessages([
                'wellness_duration_id' => 'Please select a valid wellness duration.',
            ]);
        }

        $durationId = $duration?->id;

        $this->duration_label = $duration
            ? $duration->duration_label . ' - ' . $duration->name
            : '';

        $name = $this->packageName();

        /*
         * Prevent duplicate package combinations.
         */

        $duplicate = TourPackage::where('tour_id', $this->tour->id)
            ->where('name', $name)
            ->when(
                $this->package,
                fn ($query) => $query->where('id', '!=', $this->package->id)
            )
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages([
                'travel_tier' => 'This package combination already exists for this tour.',
            ]);
        }

        /*
         * Save everything in one transaction.
         */

        DB::transaction(function () use (
            $type,
            $tier,
            $duration,
            $durationId,
            $name
        ) {
            $data = [
                'name' => $name,

                'package_type' => $type,

                'travel_tier' => $tier,

                'wellness_duration_id' => $durationId,

                // Retain the old value for compatibility with existing code.
                'wellness_duration' => $duration
                    ? (string) $duration->min_days
                    : null,

                'duration_label' => $duration
                    ? $duration->duration_label . ' - ' . $duration->name
                    : null,

                'price' => $this->price,

                'description' => $this->description,

                'inclusions' => $this->inclusions,

                'exclusions' => $this->exclusions,

                'override_itinerary' => $this->override_itinerary,

                'override_inclusions' => $this->override_inclusions,

                'override_exclusions' => $this->override_exclusions,

                'sort_order' => $this->sort_order,

                'is_active' => $this->is_active,
            ];

            $package = $this->package ?: $this->tour->packages()->make();

            $package->fill($data);

            $package->tour()->associate($this->tour);

            $package->save();

            /*
             * Save package itinerary only when override is enabled.
             */

            $package->days()->delete();

            if ($this->override_itinerary) {
                $package->days()->createMany($this->days);
            }

            /*
             * Save seasonal prices.
             */

            $package->seasons()->delete();

            if (!empty($this->seasons)) {
                $package->seasons()->createMany($this->seasons);
            }
        });

        session()->flash(
            'success',
            $this->package
                ? 'Package updated successfully.'
                : 'Package created successfully.'
        );

        return redirect()->route(
            'admin.tours.packages.index',
            $this->tour->id
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Render
    |--------------------------------------------------------------------------
    */

    public function render()
    {
        $wellnessDurations = WellnessDuration::query()
            ->where(function ($query) {
                $query->where('is_active', true);

                // Keep the currently selected duration available
                // when editing a package that uses an inactive duration.
                if ($this->wellness_duration_id) {
                    $query->orWhere('id', $this->wellness_duration_id);
                }
            })
            ->orderBy('sort_order')
            ->orderBy('min_days')
            ->get();

        return view(
            'livewire.admin.tours.packages.form',
            compact('wellnessDurations')
        )
            ->extends('admin.layouts.master')
            ->section('content');
    }
}

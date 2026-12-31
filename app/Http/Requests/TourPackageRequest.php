<?php

namespace App\Http\Requests;

use App\Models\TourCategory;
use App\Support\TourCatalog;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TourPackageRequest extends FormRequest
{
    public const MAX_GALLERY = 3;
    public const MAX_GOOD_TO_KNOW = 3;

    /** travel, wellness or combo, from the selected category. */
    public function layout(): string
    {
        return TourCatalog::type(TourCategory::find($this->input('tour_category_id')));
    }

    public function authorize(): bool
    {
        return true;
    }

    /** Does the selected category use tiers? (yes when no category is picked) */
    public function usesTiers(): bool
    {
        return TourCategory::find($this->input('tour_category_id'))?->usesTiers() ?? true;
    }

    /**
     * Drop completely empty season rows and empty itinerary rows,
     * so an accidental blank "Add" click doesn't fail validation.
     */
    protected function prepareForValidation(): void
    {
        $seasons = collect($this->input('seasons', []))
            ->filter(fn ($s) => filled($s['name'] ?? null)
                || filled($s['start_date'] ?? null)
                || filled($s['end_date'] ?? null)
                || filled($s['price'] ?? null))
            ->values()->all();

        $tiers = collect($this->input('tiers', []))->map(function ($tier) {
            $tier['itineraries'] = collect($tier['itineraries'] ?? [])
                ->filter(fn ($d) => $this->keepDay($d))
                ->values()->all();
            return $tier;
        })->values()->all();

        $facts = collect($this->input('facts', []))
            ->filter(fn ($f) => filled($f['value'] ?? null))
            ->values()->all();

        $itineraries = collect($this->input('itineraries', []))
            ->filter(fn ($d) => $this->keepDay($d))
            ->values()->all();

        foreach (['good_to_know'] as $key) {
            $this->merge([$key => collect($this->input($key, []))
                ->filter(fn ($r) => filled($r['title'] ?? null) || filled($r['text'] ?? null))->values()->all()]);
        }

        $this->merge([
            'seasons'     => $seasons,
            'tiers'       => $this->usesTiers() ? $tiers : [],
            'facts'       => $facts,
            'itineraries' => $itineraries,
        ]);
    }

    /** Filled rows only. Travel and combo itineraries cannot go past the number of days. */
    private function keepDay(array $day): bool
    {
        if (blank($day['title'] ?? null) && blank($day['description'] ?? null)) {
            return false;
        }

        $days = (int) $this->input('days');

        return $this->layout() === 'wellness' || $days < 1 || (int) ($day['day_number'] ?? 0) <= $days;
    }

    public function rules(): array
    {
        $rules = [
            'tour_category_id'    => 'required|exists:tour_categories,id',
            'tour_subcategory_id' => [
                'required',
                Rule::exists('tour_subcategories', 'id')
                    ->where('tour_category_id', $this->input('tour_category_id')),
            ],
            'title'                => 'required|string|max:255',
            'location'             => 'nullable|string|max:400',
            'default_price'        => 'nullable|numeric|min:0|max:99999999',
            'days'                 => 'required|integer|min:1|max:60',
            'nights'               => 'required|integer|min:0',
            'short_description'    => 'nullable|string|max:1000',
            'overview'             => 'nullable|string',
            'good_to_know'         => 'nullable|array|max:' . self::MAX_GOOD_TO_KNOW,
            'slug'                 => ['nullable', 'string', 'max:255', Rule::unique('tour_packages', 'slug')->ignore($this->route('package'))],
            'good_to_know.*.title' => 'nullable|string|max:400',
            'good_to_know.*.text'  => 'nullable|string|max:1500',
            'treatment_note'       => 'nullable|string|max:1500',
            'tagline'              => 'nullable|string|max:500',
            // 'status'               => 'nullable|boolean',
            'is_featured'          => 'nullable|boolean',
            'cover_image'          => 'nullable|image|max:4096',
            'objective_id'         => ['nullable','integer','exists:objectives,id',],
            // Overview key facts (Starts and ends, Best months, Pace...)
            'facts'                => 'nullable|array',
            'facts.*.label'        => 'required|string|max:100',
            'facts.*.value'        => 'nullable|string|max:400',

            'gallery'          => 'nullable|array',
            'gallery.*'        => 'image|max:4096',
            'delete_images'    => 'nullable|array',
            'delete_images.*'  => 'integer',

            // Seasons (package level)
            'seasons'              => 'nullable|array',
            'seasons.*.id'         => 'nullable|integer',
            'seasons.*.name'       => 'nullable|string|max:100',
            'seasons.*.start_date' => 'required|date',
            'seasons.*.end_date'   => 'required|date|after_or_equal:seasons.*.start_date',
            'seasons.*.price'      => 'required|numeric|min:0',

        ];

        if (! $this->usesTiers()) {
            return $rules + [
                'itineraries'               => 'nullable|array',
                'itineraries.*.day_number'  => 'required|integer|min:1',
                'itineraries.*.title'       => 'required|string|max:400',
                'itineraries.*.description' => 'nullable|string|max:1500',
                'included'                  => 'nullable|array',
                'included.*'                => 'nullable|string|max:400',
                'excluded'                  => 'nullable|array',
                'excluded.*'                => 'nullable|string|max:400',
            ];
        }

        return $rules + [
            // Tiers (each has its own itinerary / included / excluded)
            'tiers'                              => 'required|array|min:1',
            'tiers.*.id'                         => 'nullable|integer',
            'tiers.*.name'                       => 'required|string|max:100',
            'tiers.*.price'                      => 'required|numeric|min:0',
            'tiers.*.description'                => 'nullable|string|max:1500',
            'tiers.*.highlights'                 => 'nullable|array',
            'tiers.*.highlights.*'               => 'nullable|string|max:400',
            'tiers.*.itineraries'                => 'nullable|array',
            'tiers.*.itineraries.*.day_number'   => 'required|integer|min:1',
            'tiers.*.itineraries.*.title'        => 'required|string|max:400',
            'tiers.*.itineraries.*.description'  => 'nullable|string|max:1500',
            'tiers.*.included'                   => 'nullable|array',
            'tiers.*.included.*'                 => 'nullable|string|max:400',
            'tiers.*.excluded'                   => 'nullable|array',
            'tiers.*.excluded.*'                 => 'nullable|string|max:400',
        ];
    }

    public function attributes(): array
    {
        return [
            'tour_category_id'    => 'category',
            'tour_subcategory_id' => 'subcategory',
            'good_to_know'        => 'good to know',
            'seasons.*.start_date' => 'season start date',
            'seasons.*.end_date'   => 'season end date',
            'seasons.*.price'      => 'season price',
            'tiers.*.name'         => 'tier name',
            'tiers.*.price'        => 'tier price',
            'facts.*.label'        => 'key fact label',
            'tiers.*.itineraries.*.day_number' => 'itinerary day',
            'tiers.*.itineraries.*.title'      => 'itinerary title',
            'itineraries.*.day_number'         => 'itinerary day',
            'itineraries.*.title'              => 'itinerary title',
        ];
    }

    /**
     * Two seasons of the same package must not cover the same date,
     * otherwise the season price for a date would be ambiguous.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($v) {
            if ($v->errors()->isNotEmpty()) {
                return;
            }

            $package = $this->route('package');
            $kept = $package ? $package->images()->whereNotIn('id', (array) $this->input('delete_images', []))->count() : 0;

            if ($kept + count((array) $this->file('gallery', [])) > self::MAX_GALLERY) {
                $v->errors()->add('gallery', 'The gallery can have at most ' . self::MAX_GALLERY . ' images. Delete some or choose fewer.');
                return;
            }

            $seasons = collect($this->input('seasons', []))
                ->sortBy('start_date')->values();

            for ($i = 1; $i < $seasons->count(); $i++) {
                $prev = $seasons[$i - 1];
                $curr = $seasons[$i];

                if (Carbon::parse($curr['start_date'])->lte(Carbon::parse($prev['end_date']))) {
                    $v->errors()->add(
                        'seasons',
                        "Season dates overlap: {$prev['start_date']} to {$prev['end_date']} and {$curr['start_date']} to {$curr['end_date']}."
                    );
                    return;
                }
            }
        });
    }
}

<?php

namespace App\Support;

use App\Models\Objective;
use App\Models\TourCategory;
use App\Models\TourPackage;
use App\Models\TourSubcategory;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Maps packages and their related tables to the Excel sheets and back.
 * Images are managed on the package edit page and are never touched here.
 */
class PackageTransfer
{
    private const FIELDS = [
        'title', 'slug', 'location', 'days', 'nights', 'default_price', 'short_description',
        'tagline', 'overview', 'good_to_know', 'treatment_note', 'is_featured',
        'is_senior_friendly', 'booking_cutoff_days',
    ];
    private const SEASON = ['name', 'start_date', 'end_date', 'price', 'booking_cutoff_days'];
    private const DAY = ['day_number', 'title', 'description'];

    public function __construct(private PackageExcel $excel)
    {
    }

    /** Build the workbook and return its temporary path. No packages = blank template. */
    public function export(iterable $packages): string
    {
        $sheets = array_fill_keys(array_keys(PackageExcel::SHEETS), []);

        foreach ($packages as $p) {
            $p->loadMissing([
                'category', 'subcategory', 'objective', 'facts', 'seasons',
                'itineraries', 'allInclusions', 'tiers.itineraries', 'tiers.allInclusions',
            ]);
            $key = ['package_code' => $p->tour_code ?: 'P' . $p->id];

            $sheets['Packages'][] = $key + [
                'category'           => $p->category?->name,
                'subcategory'        => $p->subcategory?->name,
                'objective'          => $p->objective?->name,
                'default_price'      => (float) $p->default_price,
                'is_featured'        => $p->is_featured ? 'yes' : 'no',
                'is_senior_friendly' => $p->is_senior_friendly ? 'yes' : 'no',
            ] + Arr::only($p->getAttributes(), [
                'slug', 'title', 'location', 'days', 'nights', 'tagline', 'short_description',
                'overview', 'treatment_note', 'booking_cutoff_days',
            ]);

            // Only the details that the category actually uses.
            $owners = $p->usesTiers() ? $p->tiers->all() : [$p];
            foreach ($owners as $owner) {
                $tier = $owner === $p ? null : $owner->name;
                if ($tier !== null) {
                    $sheets['Tiers'][] = $key + [
                        'name'        => $tier,
                        'price'       => (float) $owner->price,
                        'description' => $owner->description,
                        'highlights'  => implode("\n", $owner->highlights ?? []),
                    ];
                }
                foreach ($owner->itineraries as $day) {
                    $sheets['Itineraries'][] = $key + ['tier' => $tier] + $day->only(self::DAY);
                }
                foreach ($owner->allInclusions as $inclusion) {
                    $sheets['Inclusions'][] = $key + ['tier' => $tier, 'type' => $inclusion->type, 'item' => $inclusion->item];
                }
            }

            foreach ($p->seasons as $s) {
                $sheets['Seasons'][] = $key + [
                    'name'                => $s->name,
                    'start_date'          => $s->start_date->format('Y-m-d'),
                    'end_date'            => $s->end_date->format('Y-m-d'),
                    'price'               => (float) $s->price,
                    'booking_cutoff_days' => $s->booking_cutoff_days,
                ];
            }
            foreach ($p->facts as $fact) {
                $sheets['Facts'][] = $key + $fact->only(['label', 'value']);
            }
            foreach ($p->good_to_know ?? [] as $note) {
                $sheets['GoodToKnow'][] = $key + Arr::only($note, ['title', 'text']);
            }
        }

        $categories = TourCategory::ordered()->with('subcategories')->get()
            ->flatMap(fn ($c) => $c->subcategories->map(fn ($s) => [$c->name, $s->name]))
            ->all();

        $path = tempnam(sys_get_temp_dir(), 'pkg');
        $this->excel->write($path, $sheets, $categories, Objective::orderBy('name')->pluck('name')->all());

        return $path;
    }

    /** All or nothing. Returns ['created' => n, 'updated' => n]. */
    public function import(string $path): array
    {
        $rows = $this->toPackages($this->excel->read($path));

        return DB::transaction(function () use ($rows) {
            $count = ['created' => 0, 'updated' => 0];
            foreach ($rows as $code => $row) {
                try {
                    $count[$this->importOne($row)]++;
                } catch (RuntimeException $e) {
                    throw new RuntimeException("Package {$code}: {$e->getMessage()}", 0, $e);
                }
            }

            return $count;
        });
    }

    /** Join the sheets into one array per package. */
    private function toPackages(array $sheets): array
    {
        $packages = [];
        foreach ($sheets['Packages'] as $row) {
            $code = (string) $row['package_code'];
            if ($code === '' || isset($packages[$code])) {
                throw new RuntimeException("Packages row {$row['_row']}: package_code is empty or used twice.");
            }
            $row['slug'] = $row['slug'] ?: Str::limit(Str::slug((string) $row['title']), 240, '');
            if (in_array($row['slug'], array_column($packages, 'slug'), true)) {
                throw new RuntimeException("Packages row {$row['_row']}: another row has the same title or slug.");
            }
            foreach (['is_featured', 'is_senior_friendly'] as $flag) {
                $row[$flag] = in_array(strtolower((string) $row[$flag]), ['yes', 'y', '1', 'true'], true);
            }
            unset($row['_row'], $row['package_code']);
            $packages[$code] = $row + [
                'tiers' => [], 'itineraries' => [], 'included' => [], 'excluded' => [],
                'seasons' => [], 'facts' => [], 'good_to_know' => [],
            ];
        }
        if (! $packages) {
            throw new RuntimeException('The Packages sheet has no rows.');
        }

        $find = function (string $sheet, array $row) use (&$packages): string {
            $code = (string) $row['package_code'];
            if (! isset($packages[$code])) {
                throw new RuntimeException("{$sheet} row {$row['_row']}: package_code '{$code}' is not in the Packages sheet.");
            }

            return $code;
        };

        foreach ($sheets['Tiers'] as $row) {
            $code = $find('Tiers', $row);
            $packages[$code]['tiers'][strtolower((string) $row['name'])] = [
                'name'        => (string) $row['name'],
                'price'       => $row['price'],
                'description' => $row['description'],
                'highlights'  => array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $row['highlights'])))),
                'sort_order'  => count($packages[$code]['tiers']),
                'itineraries' => [], 'included' => [], 'excluded' => [],
            ];
        }

        foreach (['Itineraries', 'Inclusions'] as $sheet) {
            foreach ($sheets[$sheet] as $row) {
                $code = $find($sheet, $row);
                $tier = strtolower((string) $row['tier']);
                if ($tier !== '' && ! isset($packages[$code]['tiers'][$tier])) {
                    throw new RuntimeException("{$sheet} row {$row['_row']}: tier '{$row['tier']}' is not in the Tiers sheet.");
                }
                // A tiered package must name the tier, otherwise the row would be lost.
                if ($tier === '' && $packages[$code]['tiers']) {
                    throw new RuntimeException("{$sheet} row {$row['_row']}: fill the tier column.");
                }

                if ($tier === '') {
                    $target = &$packages[$code];
                } else {
                    $target = &$packages[$code]['tiers'][$tier];
                }

                if ($sheet === 'Itineraries') {
                    $target['itineraries'][] = Arr::only($row, self::DAY);
                } else {
                    $type = strtolower((string) $row['type']);
                    if (! in_array($type, ['included', 'excluded'], true)) {
                        throw new RuntimeException("Inclusions row {$row['_row']}: type must be included or excluded.");
                    }
                    $target[$type][] = (string) $row['item'];
                }
                unset($target);
            }
        }

        foreach (['Seasons' => 'seasons', 'Facts' => 'facts', 'GoodToKnow' => 'good_to_know'] as $sheet => $field) {
            foreach ($sheets[$sheet] as $row) {
                $code = $find($sheet, $row);
                $packages[$code][$field][] = Arr::except($row, ['_row', 'package_code']);
            }
        }

        foreach ($packages as &$package) {
            $package['tiers'] = array_values($package['tiers']);
            foreach ($package['facts'] as $i => &$fact) {
                $fact['sort_order'] = $i;
                $fact['value'] = $fact['value'] === null ? null : (string) $fact['value'];
            }
            unset($fact);
            $package['default_price'] ??= collect($package['tiers'])->min('price') ?? config('tour.default_price', 0);
        }
        unset($package);

        return $packages;
    }

    private function importOne(array $row): string
    {
        $this->check($row);

        $category = TourCategory::where('name', $row['category'])->first()
            ?? throw new RuntimeException("category '{$row['category']}' does not exist. Create it first.");

        $subcategory = TourSubcategory::where('tour_category_id', $category->id)
            ->where('name', $row['subcategory'])->first()
            ?? throw new RuntimeException("subcategory '{$row['subcategory']}' does not exist. Create it first.");

        if ($category->usesTiers() && empty($row['tiers'])) {
            throw new RuntimeException('this category needs at least one tier.');
        }

        $objective = null;
        if (! empty($row['objective'])) {
            $objective = Objective::where('name', $row['objective'])->first()
                ?? throw new RuntimeException("objective '{$row['objective']}' does not exist.");
        }

        $package = TourPackage::firstOrNew(['slug' => $row['slug']]);
        $isNew = ! $package->exists;

        $package->fill(Arr::only($row, self::FIELDS) + [
            'tour_category_id'    => $category->id,
            'tour_subcategory_id' => $subcategory->id,
            'objective_id'        => $objective?->id,
        ]);
        // Every imported package (new or existing) is unpublished until it is reviewed.
        $package->status = 'draft';
        $package->save();

        if ($isNew) {
            $package->update(['tour_code' => 'TR-' . str_pad((string) $package->id, 6, '0', STR_PAD_LEFT)]);
        }

        $package->facts()->delete();
        foreach ($row['facts'] ?? [] as $fact) {
            $package->facts()->create(Arr::only($fact, ['label', 'value', 'sort_order']));
        }

        $package->seasons()->delete();
        foreach ($row['seasons'] ?? [] as $season) {
            $package->seasons()->create(Arr::only($season, self::SEASON));
        }

        $category->usesTiers()
            ? $this->importTiers($package, $row['tiers'])
            : $this->importDetails($package, $row);

        return $isNew ? 'created' : 'updated';
    }

    private function importDetails(TourPackage $package, array $row): void
    {
        $package->itineraries()->delete();
        foreach ($row['itineraries'] ?? [] as $day) {
            $package->itineraries()->create(Arr::only($day, self::DAY));
        }

        $package->allInclusions()->delete();
        foreach (['included', 'excluded'] as $type) {
            foreach (array_filter($row[$type] ?? []) as $item) {
                $package->allInclusions()->create(['type' => $type, 'item' => $item]);
            }
        }
    }

    /** Tiers are matched by name so that their ids (used by bookings) stay the same. */
    private function importTiers(TourPackage $package, array $tiers): void
    {
        $keep = [];
        foreach ($tiers as $row) {
            $tier = $package->tiers()->firstOrNew(['name' => $row['name']]);
            $tier->fill(Arr::only($row, ['price', 'description', 'highlights', 'sort_order']))->save();
            $keep[] = $tier->id;

            $tier->itineraries()->delete();
            foreach ($row['itineraries'] ?? [] as $day) {
                $tier->itineraries()->create(Arr::only($day, self::DAY));
            }

            $tier->allInclusions()->delete();
            foreach (['included', 'excluded'] as $type) {
                foreach (array_filter($row[$type] ?? []) as $item) {
                    $tier->allInclusions()->create(['type' => $type, 'item' => $item]);
                }
            }
        }

        // Remove tiers missing from the file, unless a booking uses them.
        $package->tiers()
            ->whereNotIn('id', $keep)
            ->whereNotIn('id', DB::table('bookings')->whereNotNull('tour_package_tier_id')->select('tour_package_tier_id'))
            ->delete();
    }

    private function check(array $row): void
    {
        $rules = [
            'slug'                  => 'required|string|max:255',
            'title'                 => 'required|string|max:255',
            'category'              => 'required|string',
            'subcategory'           => 'required|string',
            'days'                  => 'required|integer|min:1',
            'nights'                => 'required|integer|min:0',
            'default_price'         => 'required|numeric|min:0|max:99999999',
            'location'              => 'nullable|string|max:400',
            'short_description'     => 'nullable|string|max:1000',
            'tagline'               => 'nullable|string|max:500',
            'facts.*.label'         => 'required|string|max:100',
            'facts.*.value'         => 'nullable|string|max:400',
            'seasons.*.start_date'  => 'required|date_format:Y-m-d',
            'seasons.*.end_date'    => 'required|date_format:Y-m-d|after_or_equal:seasons.*.start_date',
            'seasons.*.price'       => 'required|numeric|min:0',
            'tiers.*.name'          => 'required|string|max:100|distinct',
            'tiers.*.price'         => 'required|numeric|min:0',
            'included.*'            => 'nullable|string|max:400',
            'excluded.*'            => 'nullable|string|max:400',
            'booking_cutoff_days'   => 'nullable|integer|min:0|max:65535',
            'treatment_note'        => 'nullable|string|max:1500',
            'good_to_know.*.title'  => 'nullable|string|max:400',
            'good_to_know.*.text'   => 'nullable|string|max:1500',
            'seasons.*.name'        => 'nullable|string|max:100',
            'tiers.*.description'   => 'nullable|string|max:1500',
            'tiers.*.highlights.*'  => 'nullable|string|max:400',
            'tiers.*.included.*'    => 'nullable|string|max:400',
            'tiers.*.excluded.*'    => 'nullable|string|max:400',
        ];
        foreach (['itineraries.*', 'tiers.*.itineraries.*'] as $day) {
            $rules["{$day}.day_number"] = 'required|integer|min:1';
            $rules["{$day}.title"] = 'required|string|max:400';
            $rules["{$day}.description"] = 'nullable|string|max:1500';
        }

        $validator = Validator::make($row, $rules);
        if ($validator->fails()) {
            throw new RuntimeException($validator->errors()->first());
        }

        $seasons = collect($row['seasons'] ?? [])->sortBy('start_date')->values();
        for ($i = 1; $i < $seasons->count(); $i++) {
            if ($seasons[$i]['start_date'] <= $seasons[$i - 1]['end_date']) {
                throw new RuntimeException('season dates overlap.');
            }
        }
    }
}

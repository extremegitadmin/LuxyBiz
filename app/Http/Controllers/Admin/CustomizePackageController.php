<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CustomizePackage;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

/** Admin > Customize: packages (website cards) and the places to visit inside each one. */
class CustomizePackageController extends Controller
{
    // Change these if your table or column names are different.
    private const CATEGORY_TABLE = 'tour_categories';
    private const PACKAGE_TABLE = 'tour_packages';
    private const NAME_COLUMN = 'name';            // categories
    private const PACKAGE_NAME_COLUMN = 'title';   // tour packages
    private const DAYS_COLUMN = 'days';            // number of days in tour_packages

    public function index()
    {
        $table = (new CustomizePackage)->getTable();

        // Package and category titles are read from their own tables.
        $packages = CustomizePackage::query()
            ->leftJoin(self::PACKAGE_TABLE . ' as tp', 'tp.id', '=', $table . '.tour_package_id')
            ->leftJoin(self::CATEGORY_TABLE . ' as tc', 'tc.id', '=', $table . '.tour_category_id')
            ->select($table . '.*', 'tp.' . self::PACKAGE_NAME_COLUMN . ' as package_title', 'tc.' . self::NAME_COLUMN . ' as category_title')
            ->withCount('placeRows as places_count')
            ->orderBy('package_title')
            ->get();

        return view('admin.customize.index', ['packages' => $packages]);
    }

    public function create()
    {
        return view('admin.customize.form', [
            'package' => new CustomizePackage(),
            'tourCategories' => $this->tourCategories(),
            // Only tour packages that have not been customized yet.
            'tourPackages' => $this->tourPackages()
                ->whereNotIn('id', CustomizePackage::query()->whereNotNull('tour_package_id')->pluck('tour_package_id'))
                ->values(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request, true, $this->packageDays($request->input('tour_package_id')));
        if ($response = $this->duplicatePlaceNames($data['places'])) {
            return $response;
        }

        $package = DB::transaction(function () use ($data) {
            $package = new CustomizePackage();
            $package->tour_category_id = $data['tour_category_id'];
            $package->tour_package_id = $data['tour_package_id'];
            $package->category = $this->categoryName($data['tour_category_id']);
            $package->is_active = true;
            $package->save();

            $this->syncPlaces($package, $data['places']);

            return $package;
        });

        Audit::log('customize.created', $package, ['places' => count($data['places'])]);

        return redirect()->route('admin.customize.edit', $package)->with('success', 'Package created.');
    }

    public function edit(CustomizePackage $package)
    {
        $package->load('places');

        return view('admin.customize.form', [
            'package' => $package,
            'tourCategories' => $this->tourCategories(),
            'categoryTitle' => $this->categoryName($package->tour_category_id),
            'packageTitle' => $this->packageName($package->tour_package_id),
            'days' => $this->packageDays($package->tour_package_id),
        ]);
    }

    /** Only the places can be changed. Category and tour package stay as they were added. */
    public function update(Request $request, CustomizePackage $package)
    {
        $data = $this->validated($request, false, $this->packageDays($package->tour_package_id));
        if ($response = $this->duplicatePlaceNames($data['places'])) {
            return $response;
        }

        DB::transaction(fn () => $this->syncPlaces($package, $data['places']));

        Audit::log('customize.updated', $package, ['places' => count($data['places'])]);

        return back()->with('success', 'Places saved.');
    }

    public function toggle(CustomizePackage $package)
    {
        $package->update(['is_active' => ! $package->is_active]);
        Audit::log($package->is_active ? 'customize.activated' : 'customize.deactivated', $package);

        return back()->with('success', $package->is_active ? 'Package is now visible on the website.' : 'Package hidden from the website.');
    }

    public function destroy(CustomizePackage $package)
    {
        Audit::log('customize.deleted', $package, ['tour_package_id' => $package->tour_package_id]);

        if ($package->image) {
            Storage::disk('public')->delete($package->image);
        }
        $package->delete();   // its places are removed with it

        return redirect()->route('admin.customize.index')->with('success', 'Package deleted.');
    }

    // ------------------------------------------------------------------

    private function validated(Request $request, bool $creating, int $days): array
    {
        $rules = [
            'places' => ['required', 'array', 'min:1', 'max:500'],
            'places.*.id' => ['nullable', 'integer'],
            'places.*.day' => ['required', 'integer', 'min:1', 'max:' . max(1, $days)],
            'places.*.name' => ['required', 'string', 'max:160'],
            'places.*.is_active' => ['nullable', 'boolean'],
        ];

        if ($creating) {
            $rules['tour_category_id'] = ['required', 'integer', Rule::exists(self::CATEGORY_TABLE, 'id')];
            $rules['tour_package_id'] = ['required', 'integer',
                Rule::exists(self::PACKAGE_TABLE, 'id')->where('tour_category_id', $request->input('tour_category_id')),
                Rule::unique((new CustomizePackage)->getTable(), 'tour_package_id'),
            ];
        }

        return $request->validate($rules, [
            'places.required' => 'Add at least one option.',
            'places.min' => 'Add at least one option.',
            'tour_package_id.exists' => 'The selected tour package does not belong to this category.',
            'tour_package_id.unique' => 'This tour package is already added. Edit it from the list instead.',
        ], [
            'tour_category_id' => 'tour category',
            'tour_package_id' => 'tour package',
            'places.*.name' => 'option',
            'places.*.day' => 'day',
        ]);
    }

    /** The same option twice on one day is a mistake. It may repeat on another day. */
    private function duplicatePlaceNames(array $places)
    {
        $dupes = collect($places)
            ->map(fn ($p) => 'Day ' . (int) $p['day'] . ': ' . mb_strtolower(trim($p['name'])))
            ->duplicates();

        return $dupes->isEmpty() ? null : back()->withInput()->withErrors(['places' => 'Repeated option. ' . $dupes->unique()->implode(', ')]);
    }

    /**
     * Update rows that already exist (their ids stay the same, which matters once bookings refer to them),
     * add new rows, and delete rows that were removed from the form. Row order = order on screen.
     */
    private function syncPlaces(CustomizePackage $package, array $rows): void
    {
        $existing = $package->places()->pluck('id')->all();
        $keep = [];

        foreach (array_values($rows) as $i => $row) {
            $attributes = [
                'name' => trim($row['name']),
                'is_active' => (bool) ($row['is_active'] ?? true),
                'sort_order' => $i,
                'day_number' => (int) $row['day'],
            ];

            $id = isset($row['id']) ? (int) $row['id'] : null;

            if ($id && in_array($id, $existing, true)) {
                $package->places()->whereKey($id)->update($attributes);
                $keep[] = $id;
            } else {
                $keep[] = $package->places()->create($attributes + ['price' => 0])->id;
            }
        }

        $package->places()->whereNotIn('id', $keep)->delete();
    }

    private function tourCategories()
    {
        return $this->activeRows(self::CATEGORY_TABLE)
            ->orderBy(self::NAME_COLUMN)
            ->get(['id', self::NAME_COLUMN . ' as name']);
    }

    private function tourPackages()
    {
        return $this->activeRows(self::PACKAGE_TABLE)
            ->orderBy(self::PACKAGE_NAME_COLUMN)
            ->get(['id', 'tour_category_id', self::PACKAGE_NAME_COLUMN . ' as name', self::DAYS_COLUMN . ' as days'])
            ->each(fn ($p) => $p->days = $this->toDays($p->days));
    }

    private function packageDays($id): int
    {
        return $this->toDays(DB::table(self::PACKAGE_TABLE)->where('id', $id)->value(self::DAYS_COLUMN));
    }

    /** Accepts 5, "5 Days" or "4 Nights / 5 Days". */
    private function toDays($value): int
    {
        return preg_match('/(\d+)\s*d/i', (string) $value, $m) ? (int) $m[1] : (int) $value;
    }

    /** Skips soft-deleted rows when the table has a deleted_at column. */
    private function activeRows(string $table)
    {
        return DB::table($table)
            ->when(Schema::hasColumn($table, 'deleted_at'), fn ($q) => $q->whereNull('deleted_at'));
    }

    private function packageName($id): string
    {
        return (string) DB::table(self::PACKAGE_TABLE)->where('id', $id)->value(self::PACKAGE_NAME_COLUMN);
    }

    /** The old `category` text column is still filled, so the website and filters keep working. */
    private function categoryName($id): string
    {
        $name = DB::table(self::CATEGORY_TABLE)->where('id', $id)->value(self::NAME_COLUMN);

        return mb_substr(trim((string) $name), 0, 60);
    }
}
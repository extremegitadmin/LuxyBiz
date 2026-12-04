<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CustomizePackage;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Admin > Customize: packages (website cards) and the places to visit inside each one. */
class CustomizePackageController extends Controller
{
    public function index(Request $request)
    {
        $packages = CustomizePackage::query()
            ->withCount('placeRows as places_count')
            ->withMin('placeRows as min_price', 'price')
            ->withMax('placeRows as max_price', 'price')
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%' . $request->q . '%';
                $q->where(fn ($w) => $w->where('name', 'like', $term)->orWhere('description', 'like', $term));
            })
            ->when($request->filled('category'), fn ($q) => $q->where('category', $request->category))
            ->when($request->status === 'active', fn ($q) => $q->where('is_active', true))
            ->when($request->status === 'inactive', fn ($q) => $q->where('is_active', false))
            ->orderBy('sort_order')->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.customize.index', [
            'packages' => $packages,
            'categories' => CustomizePackage::query()->distinct()->orderBy('category')->pluck('category'),
        ]);
    }

    public function create()
    {
        return view('admin.customize.form', [
            'package' => new CustomizePackage(['is_active' => true, 'sort_order' => 0]),
            'categories' => $this->categoryOptions(),
            'symbol' => CustomizePackage::currencySymbol(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        if ($response = $this->duplicatePlaceNames($data['places'])) {
            return $response;
        }

        $package = DB::transaction(function () use ($request, $data) {
            $package = new CustomizePackage([
                'name' => trim($data['name']),
                'slug' => CustomizePackage::uniqueSlug($data['name']),
                'category' => trim($data['category']),
                'description' => $data['description'] ?? null,
                'sort_order' => (int) ($data['sort_order'] ?? 0),
                'is_active' => $request->boolean('is_active'),
            ]);

            if ($request->hasFile('image')) {
                $package->image = $request->file('image')->store('customize', 'public');
            }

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
            'categories' => $this->categoryOptions(),
            'symbol' => CustomizePackage::currencySymbol(),
        ]);
    }

    public function update(Request $request, CustomizePackage $package)
    {
        $data = $this->validated($request);
        if ($response = $this->duplicatePlaceNames($data['places'])) {
            return $response;
        }

        $oldImage = $package->image;
        $newImage = null;

        DB::transaction(function () use ($request, $data, $package, &$newImage) {
            // The slug stays the same on purpose, so links to the package never break after a rename.
            $package->fill([
                'name' => trim($data['name']),
                'category' => trim($data['category']),
                'description' => $data['description'] ?? null,
                'sort_order' => (int) ($data['sort_order'] ?? 0),
                'is_active' => $request->boolean('is_active'),
            ]);

            if ($request->hasFile('image')) {
                $newImage = $request->file('image')->store('customize', 'public');
                $package->image = $newImage;
            } elseif ($request->boolean('remove_image')) {
                $package->image = null;
            }

            $package->save();
            $this->syncPlaces($package, $data['places']);
        });

        if ($oldImage && $oldImage !== $package->image) {
            Storage::disk('public')->delete($oldImage);
        }

        Audit::log('customize.updated', $package, ['places' => count($data['places'])]);

        return back()->with('success', 'Package saved.');
    }

    public function toggle(CustomizePackage $package)
    {
        $package->update(['is_active' => ! $package->is_active]);
        Audit::log($package->is_active ? 'customize.activated' : 'customize.deactivated', $package);

        return back()->with('success', $package->is_active ? 'Package is now visible on the website.' : 'Package hidden from the website.');
    }

    public function duplicate(CustomizePackage $package)
    {
        $copy = DB::transaction(function () use ($package) {
            $copy = $package->replicate(['slug', 'image']);
            $copy->name = $package->name . ' (copy)';
            $copy->slug = CustomizePackage::uniqueSlug($copy->name);
            $copy->is_active = false;   // a copy starts hidden until you have checked it

            if ($package->image && Storage::disk('public')->exists($package->image)) {
                $path = 'customize/' . Str::uuid() . '.' . pathinfo($package->image, PATHINFO_EXTENSION);
                Storage::disk('public')->copy($package->image, $path);
                $copy->image = $path;
            }

            $copy->save();

            foreach ($package->places as $place) {
                $copy->places()->create($place->only(['name', 'description', 'price', 'is_active', 'sort_order']));
            }

            return $copy;
        });

        Audit::log('customize.duplicated', $copy, ['from' => $package->id]);

        return redirect()->route('admin.customize.edit', $copy)->with('success', 'Copy created. It is hidden until you switch it on.');
    }

    public function destroy(CustomizePackage $package)
    {
        Audit::log('customize.deleted', $package, ['name' => $package->name]);

        if ($package->image) {
            Storage::disk('public')->delete($package->image);
        }
        $package->delete();   // its places are removed with it

        return redirect()->route('admin.customize.index')->with('success', 'Package deleted.');
    }

    // ------------------------------------------------------------------

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'category' => ['required', 'string', 'max:60'],
            'description' => ['nullable', 'string', 'max:2000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'is_active' => ['nullable', 'boolean'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_image' => ['nullable', 'boolean'],
            'places' => ['required', 'array', 'min:1', 'max:100'],
            'places.*.id' => ['nullable', 'integer'],
            'places.*.name' => ['required', 'string', 'max:160'],
            'places.*.price' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'places.*.description' => ['nullable', 'string', 'max:255'],
            'places.*.is_active' => ['nullable', 'boolean'],
        ], [
            'places.required' => 'Add at least one place to visit.',
            'places.min' => 'Add at least one place to visit.',
        ], [
            'places.*.name' => 'place name',
            'places.*.price' => 'place price',
            'places.*.description' => 'place note',
        ]);
    }

    /** Two rows with the same place name in one package would confuse visitors. */
    private function duplicatePlaceNames(array $places)
    {
        $dupes = collect($places)->pluck('name')->map(fn ($n) => mb_strtolower(trim($n)))->duplicates();

        return $dupes->isEmpty() ? null : back()->withInput()->withErrors(['places' => 'Two places have the same name: ' . $dupes->unique()->implode(', ') . '.']);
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
                'description' => filled($row['description'] ?? null) ? trim($row['description']) : null,
                'price' => round((float) $row['price'], 2),
                'is_active' => (bool) ($row['is_active'] ?? true),
                'sort_order' => $i,
            ];

            $id = isset($row['id']) ? (int) $row['id'] : null;

            if ($id && in_array($id, $existing, true)) {
                $package->places()->whereKey($id)->update($attributes);
                $keep[] = $id;
            } else {
                $keep[] = $package->places()->create($attributes)->id;
            }
        }

        $package->places()->whereNotIn('id', $keep)->delete();
    }

    private function categoryOptions(): array
    {
        return collect(CustomizePackage::SUGGESTED_CATEGORIES)
            ->merge(CustomizePackage::query()->distinct()->pluck('category'))
            ->unique()->sort()->values()->all();
    }
}

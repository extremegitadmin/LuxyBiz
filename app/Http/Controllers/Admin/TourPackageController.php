<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\TourPackageRequest;
use App\Models\TourCategory;
use App\Models\TourPackage;
use App\Models\TourSubcategory;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use App\Models\Objective;
class TourPackageController extends Controller
{
    public function index(Request $request)
    {
        $search     = trim((string) $request->query('search'));
        $categoryId = $request->integer('category');

        $packages = TourPackage::with(['category', 'subcategory'])
            ->withCount(['tiers', 'seasons'])
            ->when($search !== '', fn ($query) => $query->where(fn ($q) => $q
                ->where('title', 'like', "%{$search}%")
                ->orWhere('tour_code', 'like', "%{$search}%")
                ->orWhereHas('category', fn ($c) => $c->where('name', 'like', "%{$search}%"))))
            ->when($categoryId, fn ($query) => $query->where('tour_category_id', $categoryId))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $categories = TourCategory::ordered()->get();
        $filtering  = $search !== '' || $categoryId;

        return view('admin.tour.packages.index', compact('packages', 'categories', 'search', 'categoryId', 'filtering'));
    }

    public function create()
    {
        return view('admin.tour.packages.create', $this->formData(new TourPackage()));
    }

    // public function store(TourPackageRequest $request)
    // {
    //     DB::transaction(function () use ($request) {
    //         $package = TourPackage::create(
    //             $this->packageFields($request) + ['slug' => $this->uniqueSlug($request->input('title'))]
    //         );
    //         $package->update(['tour_code' => 'TR-' . str_pad((string) $package->id, 6, '0', STR_PAD_LEFT)]);
    //         $this->syncRelations($package, $request);
    //     });
    //     return redirect()->route('admin.tour-packages.index')->with('success', 'Package created.');
    // }
    public function store(TourPackageRequest $request)
    {
        DB::transaction(function () use ($request) {
            $package = TourPackage::create(
                $this->packageFields($request) + [
                    'slug' => $this->uniqueSlug($request->input('title')),
                    'status' => 'draft',
                ]
            );
            $package->update([
                'tour_code' => 'TR-' . str_pad(
                    (string) $package->id,
                    6,
                    '0',
                    STR_PAD_LEFT
                ),
            ]);
            $this->syncRelations($package, $request);
        });
        return $this->saved($request, 'Package saved as Draft.');
    }

    public function edit(TourPackage $package)
    {
        // $package->load(['images', 'facts', 'seasons', 'tiers.itineraries', 'tiers.inclusions', 'tiers.exclusions']);
        $package->load([
            'objective',
            'images',
            'facts',
            'seasons',
            'tiers.itineraries',
            'tiers.inclusions',
            'tiers.exclusions',
            'itineraries',
            'inclusions',
            'exclusions',
        ]);
        return view('admin.tour.packages.edit', $this->formData($package));
    }

    public function update(TourPackageRequest $request, TourPackage $package)
    {
        DB::transaction(function () use ($request, $package) {
            $package->update($this->packageFields($request));
            $this->syncRelations($package, $request);
        });

        return $this->saved($request, 'Package updated.');
    }

    /** The form saves in the background, so it gets the target URL as JSON. */
    private function saved(Request $request, string $message)
    {
        $redirect = redirect()->route('admin.tour-packages.index')->with('success', $message);

        return $request->expectsJson() ? response()->json(['redirect' => $redirect->getTargetUrl()]) : $redirect;
    }

    public function destroy(TourPackage $package)
    {
        foreach ($package->images as $image) {
            Storage::disk('custom_storage')->delete($image->image_path);
        }
        if ($package->cover_image) {
            Storage::disk('custom_storage')->delete($package->cover_image);
        }

        $package->delete(); // seasons, tiers, itineraries, inclusions cascade

        return redirect()->route('admin.tour-packages.index')->with('success', 'Package deleted.');
    }

    /**
     * Public endpoint: prices of ALL tiers for a travel date.
     * final price = tier price + season price.
     */
    public function prices(Request $request, TourPackage $package)
    {
        $request->validate([
            'date'       => 'nullable|date|after_or_equal:today',
            'currency'   => 'nullable|string|size:3',
            'travellers' => 'nullable|integer|min:1|max:50',
        ]);

        abort_unless($package->status === 'published', 404);

        return response()->json($package->load('tiers')->pricesForDate(
            $request->input('date'),
            $request->input('currency'),
            (int) $request->input('travellers', 1)
        ));
    }

    // ------------------------------------------------------------------

    // private function formData(TourPackage $package): array
    // {
    //     $categoryId = old('tour_category_id', $package->tour_category_id);
    //     return [
    //         'package'       => $package,
    //         'categories'    => TourCategory::active()->ordered()->get(),
    //         'subcategories' => $categoryId
    //             ? TourSubcategory::where('tour_category_id', $categoryId)->ordered()->get()
    //             : collect(),
    //     ];
    // }
    private function formData(TourPackage $package): array
    {
        $categoryId = old('tour_category_id', $package->tour_category_id);

        return [
            'package' => $package,

            'categories' => TourCategory::active()
                ->ordered()
                ->get(),

            'subcategories' => $categoryId
                ? TourSubcategory::where('tour_category_id', $categoryId)
                    ->ordered()
                    ->get()
                : collect(),

            'objectives' => Objective::orderBy('name')->get(),
        ];
    }

    // private function packageFields(TourPackageRequest $request): array
    // {
    //     return Arr::only($request->validated(), [
    //         'tour_category_id', 'tour_subcategory_id', 'title', 'location',
    //         'days', 'nights', 'short_description', 'tagline', 'overview', 'personal_information',
    //     ]) + [
    //         'status'      => $request->boolean('status'),
    //         'is_featured' => $request->boolean('is_featured'),
    //     ];
    // }
    private function packageFields(TourPackageRequest $request): array
    {
        $fields = Arr::only($request->validated(), [
            'tour_category_id',
            'tour_subcategory_id',
            'objective_id',
            'title',
            'slug',
            'location',
            'days',
            'nights',
            'short_description',
            'tagline',
            'overview',
            'good_to_know',
            'treatment_note',
        ]);

        // An empty slug keeps the current one (create() then builds it from the title).
        if (blank($fields['slug'] ?? null)) {
            unset($fields['slug']);
        }

        // Treatment notes belong to wellness and combo packages only.
        if ($request->layout() === 'travel') {
            $fields['treatment_note'] = null;
        }

        // Removing every row must clear the column.
        $fields['good_to_know'] = $request->validated('good_to_know') ?? [];

        return $fields + [
            'is_featured'   => $request->boolean('is_featured'),
            'is_senior_friendly' => $request->boolean('is_senior_friendly'),
            'default_price' => $this->defaultPrice($request),
        ];
    }

    /** Entered value, else the lowest tier price, else the configured fallback. */
    private function defaultPrice(TourPackageRequest $request): float
    {
        return (float) ($request->validated('default_price')
            ?? collect($request->validated('tiers'))->min('price')
            ?? config('tour.default_price', 0));
    }

    private function uniqueSlug(string $title): string
    {
        $slug = Str::limit(Str::slug($title), 240, '');

        return TourPackage::where('slug', $slug)->exists()
            ? $slug . '-' . Str::lower(Str::random(4))
            : $slug;
    }

    /**
     * Gallery + seasons + tiers (with itinerary / included / excluded).
     * Existing seasons and tiers are updated by id, new ones are created,
     * removed ones are deleted. Tier ids stay stable.
     */
    private function syncRelations(TourPackage $package, TourPackageRequest $request): void
    {
        $data = $request->validated();

        // ---- Cover image (listing card): replace the old file
        if ($request->hasFile('cover_image')) {
            if ($package->cover_image) {
                Storage::disk('custom_storage')->delete($package->cover_image);
            }
            $package->update(['cover_image' => $request->file('cover_image')->store('uploads/tour-packages/covers', 'custom_storage')]);
        }

        // ---- Overview key facts
        $package->facts()->delete();
        foreach (array_values($data['facts'] ?? []) as $index => $fact) {
            $package->facts()->create([
                'label'      => $fact['label'],
                'value'      => $fact['value'] ?? null,
                'sort_order' => $index,
            ]);
        }

        // ---- Gallery: delete ticked images, add new uploads
        if (!empty($data['delete_images'])) {
            foreach ($package->images()->whereIn('id', $data['delete_images'])->get() as $image) {
                Storage::disk('custom_storage')->delete($image->image_path);
                $image->delete();
            }
        }

        $order = ($package->images()->max('sort_order') ?? -1) + 1;
        foreach ($request->file('gallery', []) as $file) {
            $package->images()->create([
                'image_path' => $file->store('uploads/tour-packages/gallery', 'custom_storage'),
                'sort_order' => $order++,
            ]);
        }

        // ---- Seasons (package level)
        $keepSeasons = [];
        foreach ($data['seasons'] ?? [] as $row) {
            $payload = Arr::only($row, ['name', 'start_date', 'end_date', 'price']);
            $season  = !empty($row['id']) ? $package->seasons()->find($row['id']) : null;

            if ($season) {
                $season->update($payload);
            } else {
                $season = $package->seasons()->create($payload);
            }
            $keepSeasons[] = $season->id;
        }
        $package->seasons()->whereNotIn('id', $keepSeasons)->delete();

        // ---- No tiers: itinerary / included / excluded sit on the package.
        // Tiers saved earlier are left untouched (bookings may refer to them).
        if (! $request->usesTiers()) {
            $package->itineraries()->delete();
            foreach ($data['itineraries'] ?? [] as $day) {
                $package->itineraries()->create(Arr::only($day, ['day_number', 'title', 'description']));
            }

            $package->allInclusions()->delete();
            foreach (['included', 'excluded'] as $type) {
                foreach (array_filter($data[$type] ?? []) as $item) {
                    $package->allInclusions()->create(['type' => $type, 'item' => $item]);
                }
            }

            return;
        }

        // ---- Tiers
        $keepTiers = [];
        foreach (array_values($data['tiers']) as $index => $row) {
            $payload = [
                'name'        => $row['name'],
                'price'       => $row['price'],
                'description' => $row['description'] ?? null,
                'highlights'  => array_values(array_filter($row['highlights'] ?? [])),
                'sort_order'  => $index,
            ];
            $tier    = !empty($row['id']) ? $package->tiers()->find($row['id']) : null;

            if ($tier) {
                $tier->update($payload);
            } else {
                $tier = $package->tiers()->create($payload);
            }
            $keepTiers[] = $tier->id;

            // Itinerary
            $tier->itineraries()->delete();
            foreach (array_values($row['itineraries'] ?? []) as $day) {
                $tier->itineraries()->create(Arr::only($day, ['day_number', 'title', 'description']));
            }

            // Included / excluded
            $tier->allInclusions()->delete();
            foreach (['included', 'excluded'] as $type) {
                foreach (array_filter($row[$type] ?? []) as $item) {
                    $tier->allInclusions()->create(['type' => $type, 'item' => $item]);
                }
            }
        }
        $package->tiers()->whereNotIn('id', $keepTiers)->delete();
    }
    public function publish(TourPackage $package)
    {
        $package->update([
            'status' => 'published',
        ]);

        return back()->with('success', 'Package published successfully.');
    }

    public function moveToDraft(TourPackage $package)
    {
        $package->update([
            'status' => 'draft',
        ]);

        return back()->with('success', 'Package moved back to Draft.');
    }
}

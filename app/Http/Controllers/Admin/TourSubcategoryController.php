<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\TourSubcategoryRequest;
use App\Models\TourCategory;
use App\Models\TourSubcategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class TourSubcategoryController extends Controller
{
    public function index(Request $request)
    {
        $subcategories = TourSubcategory::with('category')->withCount('packages')
            ->when($request->filled('category'), fn ($q) => $q->where('tour_category_id', $request->input('category')))
            ->orderBy('tour_category_id')->ordered()
            ->paginate(20)->withQueryString();

        $categories = TourCategory::ordered()->get();

        return view('admin.tour.subcategories.index', compact('subcategories', 'categories'));
    }

    public function create(Request $request)
    {
        return view('admin.tour.subcategories.create', [
            'subcategory' => new TourSubcategory([
                'status'           => true,
                'sort_order'       => 0,
                'tour_category_id' => $request->input('category'),
            ]),
            'categories'  => TourCategory::ordered()->get(),
        ]);
    }

    public function store(TourSubcategoryRequest $request)
    {
        $data = $this->fields($request);
        $data['slug'] = $data['slug'] ?: $this->uniqueSlug($data['name']);

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('uploads/tour-subcategories', 'custom_storage');
        }

        TourSubcategory::create($data);

        return redirect()->route('admin.tour-subcategories.index')->with('success', 'Subcategory added.');
    }

    public function edit(TourSubcategory $subcategory)
    {
        return view('admin.tour.subcategories.edit', [
            'subcategory' => $subcategory,
            'categories'  => TourCategory::ordered()->get(),
        ]);
    }

    public function update(TourSubcategoryRequest $request, TourSubcategory $subcategory)
    {
        $data = $this->fields($request);
        $data['slug'] = $data['slug'] ?: $this->uniqueSlug($data['name'], $subcategory->id);

        if ($request->hasFile('image')) {
            $this->deleteImage($subcategory->image);
            $data['image'] = $request->file('image')->store('uploads/tour-subcategories', 'custom_storage');
        } elseif ($request->boolean('remove_image')) {
            $this->deleteImage($subcategory->image);
            $data['image'] = null;
        }

        $subcategory->update($data);

        return redirect()->route('admin.tour-subcategories.index')->with('success', 'Subcategory updated.');
    }

    public function destroy(TourSubcategory $subcategory)
    {
        if ($subcategory->packages()->exists()) {
            return back()->withErrors('Remove this subcategory\'s packages first.');
        }

        $this->deleteImage($subcategory->image);
        $subcategory->delete();

        return redirect()->route('admin.tour-subcategories.index')->with('success', 'Subcategory deleted.');
    }

    /** Dependent dropdown on the package form. */
    public function byCategory(TourCategory $category)
    {
        return response()->json(
            $category->subcategories()->where('status', true)->ordered()->get(['id', 'name'])
        );
    }

    // ------------------------------------------------------------------

    private function fields(TourSubcategoryRequest $request): array
    {
        $v = $request->validated();

        return [
            'tour_category_id' => (int) $v['tour_category_id'],
            'name'             => $v['name'],
            'slug'             => $v['slug'] ?? null,
            'sort_order'       => (int) ($v['sort_order'] ?? 0),
            'status'           => $request->boolean('status'),
        ];
    }

    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'subcategory';
        $slug = $base;
        $i = 2;

        while (TourSubcategory::where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }

    private function deleteImage(?string $path): void
    {
        if ($path) {
            Storage::disk('custom_storage')->delete($path);
        }
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\TourCategoryRequest;
use App\Models\TourCategory;
use App\Support\TourCatalog;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class TourCategoryController extends Controller
{
    public function index()
    {
        $categories = TourCategory::withCount('subcategories')->ordered()->paginate(20);

        return view('admin.tour.categories.index', compact('categories'));
    }

    public function create()
    {
        return view('admin.tour.categories.create', ['category' => new TourCategory(['status' => true, 'sort_order' => 0])]);
    }

    public function store(TourCategoryRequest $request)
    {
        $data = $this->fields($request);
        $data['slug'] = $data['slug'] ?: $this->uniqueSlug($data['name']);

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('uploads/tour-categories', 'custom_storage');
        }

        TourCategory::create($data);

        return redirect()->route('admin.tour-categories.index')->with('success', 'Category added.');
    }

    public function show(TourCategory $category)
    {
        return view('admin.tour.categories.show', compact('category'));
    }

    public function edit(TourCategory $category)
    {
        return view('admin.tour.categories.edit', compact('category'));
    }

    /** Only the slug, image and sort order can change. */
    public function update(Request $request, TourCategory $category)
    {
        $data = $request->validate([
            'slug'       => ['required', 'string', 'max:100', 'alpha_dash', Rule::unique('tour_categories', 'slug')->ignore($category->id)],
            'image'      => 'nullable|image|max:4096',
            'sort_order' => 'required|integer|min:0',
        ]);

        // The slug must not turn, say, a travel category into a wellness one.
        $renamed = (clone $category)->setAttribute('slug', $data['slug']);
        if (TourCatalog::type($renamed) !== TourCatalog::type($category) || $renamed->usesTiers() !== $category->usesTiers()) {
            return back()->withInput()->withErrors(['slug' => 'This slug would change the package layout of this category. Choose another one.']);
        }

        unset($data['image']);

        if ($request->hasFile('image')) {
            $this->deleteImage($category->image);
            $data['image'] = $request->file('image')->store('uploads/tour-categories', 'custom_storage');
        }

        $category->update($data);

        return redirect()->route('admin.tour-categories.index')->with('success', 'Category updated.');
    }

    public function destroy(TourCategory $category)
    {
        if ($category->subcategories()->exists() || $category->packages()->exists()) {
            return back()->withErrors('Remove this category\'s subcategories and packages first.');
        }

        $this->deleteImage($category->image);
        $category->delete();

        return redirect()->route('admin.tour-categories.index')->with('success', 'Category deleted.');
    }

    // ------------------------------------------------------------------

    /** Text/number/boolean columns only. The image file is handled separately. */
    private function fields(TourCategoryRequest $request): array
    {
        $v = $request->validated();

        return [
            'name'              => $v['name'],
            'slug'              => $v['slug'] ?? null,
            'short_description' => $v['short_description'] ?? null,
            'sort_order'        => (int) ($v['sort_order'] ?? 0),
            'status'            => $request->boolean('status'),
        ];
    }

    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'category';
        $slug = $base;
        $i = 2;

        while (TourCategory::where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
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

    public function subcategories(TourCategory $category)
    {
        return response()->json(
            $category->subcategories()
                ->select('id', 'name')
                ->orderBy('name')
                ->get()
        );
    }
}

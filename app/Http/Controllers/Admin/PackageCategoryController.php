<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TourCategory;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PackageCategoryController extends Controller
{
    public function index()
    {
        $categories = TourCategory::with('parent')
            ->orderBy('id', 'desc')
            ->paginate(15);

        return view('admin.package-categories.index', compact('categories'));
    }

    public function create()
    {
        $categories = TourCategory::whereNull('parent_id')->get();

        return view('admin.package-categories.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category_type' => [
                'required',
                Rule::in(['travel', 'wellness', 'combined']),
            ],
            'parent_id' => ['nullable', 'exists:tour_categories,id'],
        ]);

        if (!empty($validated['parent_id'])) {
            $parent = TourCategory::findOrFail($validated['parent_id']);

            $validated['category_type'] = $parent->category_type;
        }

        TourCategory::create($validated);

        return redirect()
            ->route('admin.package-categories.index')
            ->with('success', 'Package category created successfully.');
    }

    public function edit($id)
    {
        $category = TourCategory::findOrFail($id);

        $categories = TourCategory::whereNull('parent_id')
            ->where('id', '!=', $id)
            ->get();

        return view('admin.package-categories.edit', compact(
            'category',
            'categories'
        ));
    }

    public function update(Request $request, $id)
    {
        $category = TourCategory::findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category_type' => [
                'required',
                Rule::in(['travel', 'wellness', 'combined']),
            ],
            'parent_id' => ['nullable', 'exists:tour_categories,id'],
        ]);

        if ($validated['parent_id'] == $category->id) {
            return back()->withErrors([
                'parent_id' => 'A category cannot be its own parent.',
            ])->withInput();
        }

        if (!empty($validated['parent_id'])) {
            $parent = TourCategory::findOrFail($validated['parent_id']);

            $validated['category_type'] = $parent->category_type;
        }

        $category->update($validated);

        return redirect()
            ->route('admin.package-categories.index')
            ->with('success', 'Package category updated successfully.');
    }

    public function destroy($id)
    {
        $category = TourCategory::with('children', 'tours')
            ->findOrFail($id);

        if ($category->children()->exists()) {
            return back()->with('error', 'Delete its subcategories first.');
        }

        if ($category->tours()->exists()) {
            return back()->with('error', 'This category is already assigned to tours.');
        }

        $category->delete();

        return redirect()
            ->route('admin.package-categories.index')
            ->with('success', 'Package category deleted successfully.');
    }
}
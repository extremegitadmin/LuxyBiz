<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\TourCategory;
use App\Models\TourSubcategory;
use App\Support\TourCatalog;
use Illuminate\Support\Str;

/** Clean /packages/... URLs. Anything unpublished or inactive is a 404. */
class TourPageController extends Controller
{
    public function listing(string $category, ?string $subcategory = null)
    {
        $model = TourCategory::active()->where('slug', $category)->firstOrFail();

        if ($subcategory) {
            TourSubcategory::active()->where('tour_category_id', $model->id)->where('slug', $subcategory)->firstOrFail();
        }

        return view([
            'travel' => 'pages.travel-packages',
            'wellness' => 'pages.wellness-packages',
            'combo' => 'pages.travel-wellness-combos',
        ][TourCatalog::type($model)]);
    }

    public function show(string $category, string $package)
    {
        $model = $this->find($category, $package);
        $type = TourCatalog::type($model->category);

        if (TourCatalog::tiers($model)->isNotEmpty()) {
            return redirect()->route('packages.tiers', [$category, $package]);
        }

        return view(['travel' => 'pages.tour-detail', 'wellness' => 'pages.wellness-package', 'combo' => 'pages.combo-package'][$type]);
    }

    public function tiers(string $category, string $package)
    {
        abort_if(TourCatalog::tiers($this->find($category, $package))->isEmpty(), 404);

        return view('pages.package-tiers');
    }

    public function tier(string $category, string $package, string $tier)
    {
        $model = $this->find($category, $package);
        abort_unless(TourCatalog::tiers($model)->contains(fn ($t) => Str::slug($t->name) === $tier), 404);

        return view('pages.tour-detail');
    }

    private function find(string $category, string $package)
    {
        $model = TourCatalog::packages()->first(fn ($p) => $p->slug === $package && $p->category->slug === $category);
        abort_unless($model, 404);

        return $model;
    }
}

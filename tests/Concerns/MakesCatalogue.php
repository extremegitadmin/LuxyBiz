<?php

namespace Tests\Concerns;

use App\Models\Tour;
use App\Models\TourCategory;
use App\Models\TourPackage;
use App\Models\TourPackageSeason;
use App\Models\TourPackageTier;
use App\Models\TourSubcategory;

/** Builds a catalogue package the way the CMS stores it: a package with tiers, and seasons that add to every tier price. */
trait MakesCatalogue
{
    /** @return array{package: TourPackage, tiers: array<string, TourPackageTier>} */
    protected function catalogue(array $tiers = ['Gold' => 10000], int $days = 5): array
    {
        $cat = TourCategory::query()->first() ?? TourCategory::create(['name' => 'Travel', 'slug' => 'travel-' . uniqid()]);
        $sub = TourSubcategory::query()->first() ?? TourSubcategory::create(['tour_category_id' => $cat->id, 'name' => 'Kerala', 'slug' => 'kerala-' . uniqid()]);
        $pkg = TourPackage::create([
            'tour_category_id' => $cat->id, 'tour_subcategory_id' => $sub->id, 'title' => 'Munnar Mist', 'slug' => 'munnar-' . uniqid(),
            'days' => $days, 'nights' => $days - 1, 'status' => 'published',
        ]);
        $made = [];
        foreach ($tiers as $i => $price) {
            $made[$i] = TourPackageTier::create(['tour_package_id' => $pkg->id, 'name' => $i, 'price' => $price]);
        }

        return ['package' => $pkg, 'tiers' => $made];
    }

    protected function season(TourPackage $pkg, string $name, string $from, string $to, float $addOn): TourPackageSeason
    {
        return TourPackageSeason::create(['tour_package_id' => $pkg->id, 'name' => $name, 'start_date' => $from, 'end_date' => $to, 'price' => $addOn]);
    }

    protected function tourWithDeparture(string $date = '2027-02-10', ?int $capacity = null): array
    {
        $tour = Tour::create(['title' => 'Kerala Wellness', 'slug' => 'k-' . uniqid(), 'base_price' => 1, 'currency' => 'INR', 'status' => 'published', 'duration_days' => '5 Days']);
        $dep = \App\Models\TourDeparture::create(['tour_id' => $tour->id, 'departs_on' => $date, 'capacity' => $capacity, 'status' => 'open']);

        return [$tour, $dep];
    }
}

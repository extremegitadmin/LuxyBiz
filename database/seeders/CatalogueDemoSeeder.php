<?php

namespace Database\Seeders;

use App\Models\TourCategory;
use App\Models\TourPackage;
use App\Models\TourPackageSeason;
use App\Models\TourPackageTier;
use App\Models\TourSubcategory;
use Illuminate\Database\Seeder;

/**
 * Demo catalogue for testing prices and bookings. Safe to run again (it never makes a package twice).
 * Run: php artisan db:seed --class=CatalogueDemoSeeder
 * Seasons must not overlap (one season per date). Prices are in INR. Adult price = tier price + the season add-on for the travel date.
 */
class CatalogueDemoSeeder extends Seeder
{
    public function run(): void
    {
        $travel = TourCategory::firstOrCreate(['slug' => 'travel'], ['name' => 'Travel', 'status' => true]);
        $wellness = TourCategory::firstOrCreate(['slug' => 'wellness'], ['name' => 'Wellness', 'status' => true]);
        $kerala = TourSubcategory::firstOrCreate(['slug' => 'kerala-journeys'], ['tour_category_id' => $travel->id, 'name' => 'Kerala Journeys', 'status' => true]);
        $ayur = TourSubcategory::firstOrCreate(['slug' => 'ayurveda-retreats'], ['tour_category_id' => $wellness->id, 'name' => 'Ayurveda Retreats', 'status' => true]);

        // Travel package: three tiers, three seasons (the season price is added to every tier).
        $munnar = $this->package($kerala, 'demo-munnar-mist', 'Munnar Mist and Backwaters', 5, [
            'Silver Comfort' => 18000, 'Gold Premium' => 26000, 'Platinum Signature' => 38000,
        ]);
        $this->seasons($munnar, [
            ['Monsoon', '2027-06-01', '2027-09-30', 0],
            ['Winter (autumn part)', '2026-10-01', '2026-12-19', 2500],
            ['Peak (Christmas, New Year)', '2026-12-20', '2027-01-05', 6000],
            ['Winter', '2027-01-06', '2027-03-31', 2500],
            ['Summer', '2027-04-01', '2027-05-31', 1000],
        ]);

        $coast = $this->package($kerala, 'demo-kerala-coast', 'Kerala Coast and Houseboat', 7, [
            'Silver Comfort' => 24000, 'Gold Premium' => 34000, 'Platinum Signature' => 52000,
        ]);
        $this->seasons($coast, [['All year', '2026-12-01', '2027-11-30', 0]]);

        // Wellness package: one price only (one tier).
        $retreat = $this->package($ayur, 'demo-ayurveda-retreat', 'Ayurveda Rejuvenation Retreat', 7, ['Standard' => 45000], 'Ayurveda stay with daily treatments');
        $this->seasons($retreat, [['Regular', '2026-12-01', '2026-12-19', 0], ['Peak', '2026-12-20', '2027-01-05', 5000], ['Regular (2027)', '2027-01-06', '2027-11-30', 0]]);
    }

    private function package(TourSubcategory $sub, string $slug, string $title, int $days, array $tiers, ?string $tag = null): TourPackage
    {
        $pkg = TourPackage::firstOrCreate(['slug' => $slug], [
            'tour_category_id' => $sub->tour_category_id, 'tour_subcategory_id' => $sub->id, 'title' => $title,
            'days' => $days, 'nights' => $days - 1, 'status' => 'published', 'tagline' => $tag,
            'short_description' => 'Demo package for testing prices and bookings.',
        ]);
        $order = 0;
        foreach ($tiers as $name => $price) {
            TourPackageTier::firstOrCreate(['tour_package_id' => $pkg->id, 'name' => $name], ['price' => $price, 'sort_order' => $order++]);
        }

        return $pkg;
    }

    private function seasons(TourPackage $pkg, array $rows): void
    {
        foreach ($rows as [$name, $from, $to, $price]) {
            TourPackageSeason::firstOrCreate(['tour_package_id' => $pkg->id, 'name' => $name], ['start_date' => $from, 'end_date' => $to, 'price' => $price]);
        }
    }
}

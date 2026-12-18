<?php

namespace Tests\Feature;

use App\Models\TourPackage;
use App\Services\Pricing\PricingEngine;
use Database\Seeders\CatalogueDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The demo catalogue must price correctly and must be safe to seed twice. */
class CatalogueDemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_demo_catalogue_is_priced_by_tier_and_season_and_seeding_twice_changes_nothing(): void
    {
        $this->seed(CatalogueDemoSeeder::class);
        $this->seed(CatalogueDemoSeeder::class);
        $this->assertSame(3, TourPackage::count());

        $munnar = TourPackage::where('slug', 'demo-munnar-mist')->first();
        $gold = $munnar->tiers()->where('name', 'like', 'Gold%')->first();
        $price = fn (string $date) => app(PricingEngine::class)->price($munnar, $date, 1, [], 'shared', 'INR', null, null, $gold)->subtotalInr;
        $this->assertSame(28500.0, $price('2026-11-10'));   // Winter: 26,000 + 2,500
        $this->assertSame(32000.0, $price('2026-12-25'));   // Peak: 26,000 + 6,000
        $this->assertSame(26000.0, $price('2027-07-15'));   // Monsoon: no add-on

        $retreat = TourPackage::where('slug', 'demo-ayurveda-retreat')->first();
        $this->assertSame(45000.0, app(PricingEngine::class)->price($retreat, '2027-03-01', 1, [], 'shared', 'INR')->subtotalInr);

        foreach (TourPackage::all() as $p) {   // one season per date: no overlaps
            $s = $p->seasons()->orderBy('start_date')->get();
            for ($i = 1; $i < $s->count(); $i++) {
                $this->assertTrue($s[$i - 1]->end_date < $s[$i]->start_date, $p->slug . ': ' . $s[$i]->name . ' overlaps');
            }
        }
    }
}

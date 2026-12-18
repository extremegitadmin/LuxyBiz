<?php

namespace Tests\Feature;

use App\Models\ExchangeRate;
use App\Models\GstRate;
use App\Models\TourPackage;
use App\Services\Pricing\PricingEngine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesCatalogue;
use Tests\TestCase;

/**
 * Client pricing structure (Dec 2026): Single = 1 adult, Couple = adult price x 2, Family by adults and children's ages,
 * Group by the number of travellers with an optional discount. Under 6 free, 6 to 12 get 30% off, 13 and older pay in full.
 * Adult price = tier price + the season's add-on for the travel date. GST by travel date. The seeded GST is 5% from 2026-01-01.
 */
class PricingEngineTest extends TestCase
{
    use MakesCatalogue, RefreshDatabase;

    private TourPackage $pkg;

    protected function setUp(): void
    {
        parent::setUp();
        $this->pkg = $this->catalogue(['Silver' => 8000, 'Gold' => 10000, 'Platinum' => 15000])['package'];
    }

    private function tier(string $name)
    {
        return $this->pkg->tiers()->where('name', $name)->first();
    }

    private function price(int $adults, array $kids = [], ?string $type = null, string $cur = 'INR', string $date = '2027-02-10', string $tier = 'Gold', ?float $groupPct = null, ?TourPackage $p = null)
    {
        $p ??= $this->pkg;

        return app(PricingEngine::class)->price($p, $date, $adults, $kids, 'shared', $cur, $type, $groupPct, $p->tiers()->where('name', $tier)->first());
    }

    // ---------------------------------------------------------------------------- single, couple

    public function test_single_pays_the_full_adult_price(): void
    {
        $b = $this->price(1);
        $this->assertSame(10000.0, $b->subtotalInr);
        $this->assertSame('single', $b->meta['booking_type']);
    }

    public function test_a_couple_pays_the_adult_price_twice(): void
    {
        $b = $this->price(2);
        $this->assertSame(20000.0, $b->subtotalInr);
        $this->assertSame('couple', $b->meta['booking_type']);
        $this->assertSame([10000.0, 10000.0], array_column($b->lines, 'price'));
    }

    public function test_the_room_choice_no_longer_changes_the_price(): void
    {
        $p = app(PricingEngine::class);
        $t = $this->tier('Gold');
        $this->assertSame(
            $p->price($this->pkg, '2027-02-10', 2, [], 'shared', 'INR', null, null, $t)->subtotalInr,
            $p->price($this->pkg, '2027-02-10', 2, [], 'private', 'INR', null, null, $t)->subtotalInr,
        );
    }

    public function test_gst_is_added_on_top_at_the_rate_of_the_travel_date(): void
    {
        $b = $this->price(2);   // 20,000 + 5%
        $this->assertSame(5.0, $b->gstRate);
        $this->assertSame(1000.0, $b->gstAmount);
        $this->assertSame(21000.0, $b->total);
    }

    public function test_the_gst_rate_follows_the_travel_date_not_the_booking_date(): void
    {
        GstRate::query()->update(['valid_to' => '2027-03-31']);
        GstRate::create(['rate' => 18, 'valid_from' => '2027-04-01', 'valid_to' => null, 'note' => 'new rate']);
        $this->assertSame(5.0, $this->price(1, [], null, 'INR', '2027-03-31')->gstRate);
        $this->assertSame(18.0, $this->price(1, [], null, 'INR', '2027-04-01')->gstRate);
        $this->assertSame(1800.0, $this->price(1, [], null, 'INR', '2027-04-01')->gstAmount);
    }

    public function test_a_date_with_no_gst_rate_cannot_be_priced(): void
    {
        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('tax rate');
        $this->price(1, [], null, 'INR', '2025-06-01');
    }

    // ---------------------------------------------------------------------------- children by age

    public function test_a_child_under_6_is_free_and_the_hotel_note_is_raised(): void
    {
        $b = $this->price(2, [5, 0]);
        $this->assertSame(20000.0, $b->subtotalInr);
        $this->assertSame([0.0, 0.0], [$b->lines[2]['price'], $b->lines[3]['price']]);
        $this->assertTrue($b->meta['hotel_charges_note']);
        $this->assertSame('family', $b->meta['booking_type']);
    }

    public function test_children_from_6_to_12_get_30_percent_off(): void
    {
        $b = $this->price(2, [6, 12]);
        $this->assertSame([7000.0, 7000.0], [$b->lines[2]['price_inr'], $b->lines[3]['price_inr']]);
        $this->assertSame(34000.0, $b->subtotalInr);
        $this->assertFalse($b->meta['hotel_charges_note']);
    }

    public function test_from_13_a_traveller_pays_the_full_adult_price(): void
    {
        $b = $this->price(2, [13, 17]);
        $this->assertSame([10000.0, 10000.0], [$b->lines[2]['price_inr'], $b->lines[3]['price_inr']]);
        $this->assertSame(40000.0, $b->subtotalInr);
    }

    public function test_the_age_edges_are_5_6_12_13(): void
    {
        $b = $this->price(1, [5, 6, 12, 13]);
        $this->assertSame([0.0, 7000.0, 7000.0, 10000.0], array_slice(array_column($b->lines, 'price_inr'), 1));
    }

    public function test_there_is_no_limit_on_children_per_adult(): void
    {
        $this->assertSame(10000.0, $this->price(1, [1, 2, 3, 4])->subtotalInr);   // all under 6
    }

    public function test_someone_over_17_must_be_entered_as_an_adult(): void
    {
        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('added as an adult');
        $this->price(1, [18]);
    }

    public function test_an_adult_is_needed(): void
    {
        $this->expectException(\DomainException::class);
        $this->price(0, []);
    }

    public function test_a_bad_age_is_refused(): void
    {
        $this->expectException(\DomainException::class);
        $this->price(1, [-1]);
    }

    // ---------------------------------------------------------------------------- booking type

    public static function wrong_types(): array
    {
        return [
            'single with two adults' => [2, [], 'single', 'one adult'],
            'single with a child' => [1, [4], 'single', 'one adult'],
            'couple with three adults' => [3, [], 'couple', 'exactly two adults'],
            'couple with a child' => [2, [4], 'couple', 'exactly two adults'],
            'group of two' => [2, [], 'group', '3 to 6'],
            'family of five' => [3, [8, 9], 'family', '2 to 4'],
            'family of one' => [1, [], 'family', '2 to 4'],
            'seven travellers' => [5, [8, 9], 'group', 'contact customer support'],
            'seven travellers, no type' => [7, [], null, 'contact customer support'],
            'unknown' => [2, [], 'club', 'Single, Couple, Family or Group'],
        ];
    }

    /** @dataProvider wrong_types */
    public function test_a_type_that_does_not_fit_the_travellers_is_refused(int $adults, array $kids, ?string $type, string $words): void
    {
        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage($words);
        $this->price($adults, $kids, $type);
    }

    public function test_the_type_is_found_from_the_travellers_when_not_chosen(): void
    {
        $this->assertSame('group', $this->price(3)->meta['booking_type']);           // adults only, 3 or more
        $this->assertSame('group', $this->price(6)->meta['booking_type']);
        $this->assertSame('family', $this->price(2, [8])->meta['booking_type']);
        $this->assertSame('family', $this->price(2, [8, 9])->meta['booking_type']);  // 4 in total
        $this->assertSame('group', $this->price(3, [8, 9])->meta['booking_type']);   // 5 in total with children: a group
    }

    public function test_a_family_of_two_adults_can_be_chosen_as_family_and_a_group_of_three_or_four_as_either(): void
    {
        $this->assertSame('family', $this->price(2, [], 'family')->meta['booking_type']);
        $this->assertSame('family', $this->price(3, [], 'family')->meta['booking_type']);
        $this->assertSame('group', $this->price(3, [], 'group')->meta['booking_type']);
    }

    // ---------------------------------------------------------------------------- group

    public function test_a_group_has_no_discount_unless_one_is_set(): void
    {
        $b = $this->price(6, [], 'group');
        $this->assertSame(60000.0, $b->subtotalInr);
        $this->assertSame(0.0, $b->meta['group_discount_percent']);
    }

    public function test_the_group_discount_comes_off_every_travellers_price(): void
    {
        $b = $this->price(5, [8], 'group', 'INR', '2027-02-10', 'Gold', 10.0);   // 5 adults + 1 child aged 8
        $this->assertSame([9000.0, 9000.0, 9000.0, 9000.0, 9000.0, 6300.0], array_column($b->lines, 'price_inr'));
        $this->assertSame(51300.0, $b->subtotalInr);
        $this->assertSame(10.0, $b->meta['group_discount_percent']);
    }

    public function test_the_default_group_discount_comes_from_the_settings(): void
    {
        config(['pricing.group_discount_percent' => 5]);
        $this->assertSame(57000.0, $this->price(6, [], 'group')->subtotalInr);
    }

    public function test_the_group_size_limits_are_settings(): void
    {
        config(['pricing.group_max_travelers' => 8]);
        $this->assertSame(80000.0, $this->price(8, [], 'group')->subtotalInr);   // allowed when the limit is raised
        config(['pricing.group_min_travelers' => 5]);
        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('5 to 8');
        $this->price(4, [], 'group');
    }

    public function test_the_discount_never_applies_outside_a_group(): void
    {
        $this->assertSame(20000.0, $this->price(2, [], null, 'INR', '2027-02-10', 'Gold', 50.0)->subtotalInr);
    }

    // ---------------------------------------------------------------------------- tiers and seasons

    public function test_each_tier_has_its_own_price(): void
    {
        $this->assertSame(8000.0, $this->price(1, [], null, 'INR', '2027-02-10', 'Silver')->subtotalInr);
        $this->assertSame(15000.0, $this->price(1, [], null, 'INR', '2027-02-10', 'Platinum')->subtotalInr);
        $this->assertSame('Silver', $this->price(1, [], null, 'INR', '2027-02-10', 'Silver')->meta['tier']);
    }

    public function test_the_season_adds_to_every_tier_price(): void
    {
        $this->season($this->pkg, 'Peak', '2027-12-01', '2028-01-15', 2500);
        $this->assertSame(10500.0, $this->price(1, [], null, 'INR', '2027-12-10', 'Silver')->subtotalInr);
        $this->assertSame(12500.0, $this->price(1, [], null, 'INR', '2028-01-01', 'Gold')->subtotalInr);     // window crosses the new year
        $this->assertSame(17500.0, $this->price(1, [], null, 'INR', '2027-12-01', 'Platinum')->subtotalInr);  // first day
        $this->assertSame(17500.0, $this->price(1, [], null, 'INR', '2028-01-15', 'Platinum')->subtotalInr);  // last day
        $this->assertSame('Peak', $this->price(1, [], null, 'INR', '2027-12-10')->meta['season']);
        $this->assertSame(10000.0, $this->price(1, [], null, 'INR', '2028-01-16')->subtotalInr);              // outside: the tier price
        $this->assertNull($this->price(1, [], null, 'INR', '2028-01-16')->meta['season']);
    }

    public function test_the_child_discount_is_taken_on_the_price_with_the_season(): void
    {
        $this->season($this->pkg, 'Peak', '2027-12-01', '2028-01-15', 5000);
        $b = $this->price(1, [8], null, 'INR', '2027-12-10');   // adult 15,000, child 70% = 10,500
        $this->assertSame([15000.0, 10500.0], array_column($b->lines, 'price_inr'));
    }

    public function test_a_package_with_several_tiers_needs_one_to_be_chosen(): void
    {
        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('Choose a package tier');
        app(PricingEngine::class)->price($this->pkg, '2027-02-10', 1, [], 'shared', 'INR');
    }

    public function test_a_wellness_package_with_one_tier_needs_no_choice(): void
    {
        $w = $this->catalogue(['Standard' => 25000])['package'];
        $b = app(PricingEngine::class)->price($w, '2027-02-10', 2, [], 'shared', 'INR');
        $this->assertSame(50000.0, $b->subtotalInr);
        $this->assertSame('Standard', $b->meta['tier']);
    }

    public function test_a_tier_of_another_package_is_refused(): void
    {
        $other = $this->catalogue(['Gold' => 1])['tiers']['Gold'];
        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('does not belong');
        app(PricingEngine::class)->price($this->pkg, '2027-02-10', 1, [], 'shared', 'INR', null, null, $other);
    }

    public function test_a_package_without_tiers_cannot_be_priced(): void
    {
        $none = $this->catalogue([])['package'];
        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('no price yet');
        app(PricingEngine::class)->price($none, '2027-02-10', 1, [], 'shared', 'INR');
    }

    public function test_the_end_date_follows_the_package_days(): void
    {
        $b = $this->price(1);
        $this->assertSame('2027-02-10', $b->meta['travel_start']);
        $this->assertSame('2027-02-14', $b->meta['travel_end']);   // 5 days
    }

    // ---------------------------------------------------------------------------- currency

    public function test_prices_are_converted_with_the_saved_rate_and_the_rate_is_returned(): void
    {
        ExchangeRate::create(['currency' => 'USD', 'rate' => '0.012', 'rate_date' => '2026-12-08', 'fetched_at' => now()]);
        $b = $this->price(2, [8], null, 'USD');   // 10,000 + 10,000 + 7,000 = 27,000 INR

        $this->assertSame('USD', $b->currency);
        $this->assertSame(0.012, $b->exchangeRate);
        $this->assertSame([120.0, 120.0, 84.0], array_column($b->lines, 'price'));
        $this->assertSame(324.0, $b->subtotal);
        $this->assertSame(16.2, $b->gstAmount);
        $this->assertSame(340.2, $b->total);
        $this->assertSame(27000.0, $b->subtotalInr);
    }

    public function test_the_lines_always_add_up_to_the_subtotal(): void
    {
        ExchangeRate::create(['currency' => 'EUR', 'rate' => '0.0109', 'rate_date' => '2026-12-08', 'fetched_at' => now()]);
        $b = $this->price(3, [7, 9], null, 'EUR', '2027-02-10', 'Gold', null);
        $this->assertEqualsWithDelta($b->subtotal, array_sum(array_column($b->lines, 'price')), 0.001);
    }

    public function test_an_unsupported_currency_is_refused(): void
    {
        $this->expectException(\DomainException::class);
        $this->price(1, [], null, 'XYZ');
    }
}

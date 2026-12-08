<?php

namespace Tests\Feature;

use App\Models\ExchangeRate;
use App\Models\GstRate;
use App\Models\RoomType;
use App\Models\Tour;
use App\Models\TourPackage;
use App\Models\TourPackageSeason;
use App\Services\Pricing\PricingEngine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Client pricing rules: seasonal INR price per package, 1st adult + twin rate in shared rooms, private rooms at full price,
 * children under 12 free (1 per paying adult), GST by travel date, conversion to the customer's currency.
 * The seeded masters give: Twin = 50% of the 1st adult, GST 5% from 2026-01-01.
 */
class PricingEngineTest extends TestCase
{
    use RefreshDatabase;

    private function package(float $price = 10000, ?string $tier = 'Gold'): TourPackage
    {
        $tour = Tour::create(['title' => 'Kerala Wellness', 'slug' => 'k-' . uniqid(), 'base_price' => 1, 'currency' => 'INR', 'status' => 'published', 'duration_days' => '5 Days']);

        return TourPackage::create(['tour_id' => $tour->id, 'name' => 'Kerala ' . $tier, 'package_type' => 'travel', 'travel_tier' => $tier, 'price' => $price, 'is_active' => true]);
    }

    private function price(TourPackage $p, int $adults, array $kids = [], string $mode = 'shared', string $cur = 'INR', string $date = '2027-02-10')
    {
        return app(PricingEngine::class)->price($p, $date, $adults, $kids, $mode, $cur);
    }

    public static function client_examples(): array
    {
        // [adults, mode, expected INR subtotal]  with 10,000 and a 50% twin rate
        return [
            '1 adult' => [1, 'shared', 10000],
            '2 adults shared' => [2, 'shared', 15000],
            '3 adults shared' => [3, 'shared', 25000],
            '4 adults shared' => [4, 'shared', 30000],
            '5 adults shared' => [5, 'shared', 40000],
            '2 adults private' => [2, 'private', 20000],
            '3 adults private' => [3, 'private', 30000],
            '1 adult private' => [1, 'private', 10000],
        ];
    }

    /** @dataProvider client_examples */
    public function test_the_clients_own_examples(int $adults, string $mode, int $expected): void
    {
        $b = $this->price($this->package(), $adults, [], $mode);
        $this->assertSame((float) $expected, $b->subtotalInr);
        $this->assertSame((float) $expected, $b->subtotal);   // INR to INR is 1:1
    }

    public function test_gst_is_added_on_top_at_the_rate_of_the_travel_date(): void
    {
        $b = $this->price($this->package(), 2);   // 15,000 + 5%
        $this->assertSame(5.0, $b->gstRate);
        $this->assertSame(750.0, $b->gstAmount);
        $this->assertSame(15750.0, $b->total);
    }

    public function test_the_gst_rate_follows_the_travel_date_not_the_booking_date(): void
    {
        GstRate::query()->update(['valid_to' => '2027-03-31']);
        GstRate::create(['rate' => 18, 'valid_from' => '2027-04-01', 'valid_to' => null, 'note' => 'new rate']);
        $p = $this->package();

        $this->assertSame(5.0, $this->price($p, 1, [], 'shared', 'INR', '2027-03-31')->gstRate);
        $this->assertSame(18.0, $this->price($p, 1, [], 'shared', 'INR', '2027-04-01')->gstRate);
        $this->assertSame(1800.0, $this->price($p, 1, [], 'shared', 'INR', '2027-04-01')->gstAmount);
    }

    public function test_a_date_with_no_gst_rate_cannot_be_priced(): void
    {
        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('tax rate');
        $this->price($this->package(), 1, [], 'shared', 'INR', '2025-06-01');   // before the first period
    }

    public function test_the_twin_rate_can_be_a_flat_amount(): void
    {
        RoomType::where('code', 'twin')->update(['second_adult_mode' => 'flat', 'second_adult_value' => 6000]);
        $this->assertSame(16000.0, $this->price($this->package(), 2)->subtotalInr);
    }

    public function test_the_twin_rate_follows_the_room_type_master(): void
    {
        RoomType::where('code', 'twin')->update(['second_adult_value' => 70]);
        $this->assertSame(17000.0, $this->price($this->package(), 2)->subtotalInr);
    }

    public function test_a_package_with_its_own_twin_rate_wins_over_the_master(): void
    {
        $p = $this->package();
        $p->setAttribute('twin_mode', 'percent');
        $p->setAttribute('twin_value', 80);
        $this->assertSame(18000.0, $this->price($p, 2)->subtotalInr);
    }

    public function test_a_missing_twin_rate_stops_shared_pricing(): void
    {
        RoomType::where('code', 'twin')->update(['is_active' => false]);
        $this->expectException(\DomainException::class);
        $this->price($this->package(), 2);
    }

    // ---------------------------------------------------------------------------- children

    public function test_children_under_12_are_free(): void
    {
        $b = $this->price($this->package(), 2, [5, 11]);
        $this->assertSame(15000.0, $b->subtotalInr);
        $this->assertSame(4, count($b->lines));
        $this->assertSame([0.0, 0.0], [$b->lines[2]['price'], $b->lines[3]['price']]);
        $this->assertSame(2, $b->meta['children']);
        $this->assertSame([5, 11], $b->meta['children_ages']);
    }

    public function test_one_free_child_per_paying_adult(): void
    {
        $this->assertSame(3, count($this->price($this->package(), 3, [1, 2, 3])->lines) - 3);   // 3 adults bring 3 children
        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('1 per paying adult');
        $this->price($this->package(), 2, [1, 2, 3]);
    }

    public function test_a_child_of_12_is_an_adult(): void
    {
        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('counted as an adult');
        $this->price($this->package(), 2, [12]);
    }

    public function test_an_adult_is_needed(): void
    {
        $this->expectException(\DomainException::class);
        $this->price($this->package(), 0, []);
    }

    public function test_the_room_mode_must_be_known(): void
    {
        $this->expectException(\DomainException::class);
        $this->price($this->package(), 2, [], 'dorm');
    }

    // ---------------------------------------------------------------------------- seasons

    public function test_the_price_comes_from_the_season_of_the_travel_date(): void
    {
        $p = $this->package(1);
        TourPackageSeason::create(['tour_package_id' => $p->id, 'season_name' => 'Monsoon', 'start_date' => '2027-06-01', 'end_date' => '2027-09-30', 'price' => 8000]);
        TourPackageSeason::create(['tour_package_id' => $p->id, 'season_name' => 'Peak', 'start_date' => '2027-12-01', 'end_date' => '2028-01-15', 'price' => 14000]);

        $m = $this->price($p, 1, [], 'shared', 'INR', '2027-06-01');
        $this->assertSame(8000.0, $m->subtotalInr);
        $this->assertSame('Monsoon', $m->meta['season']);
        $this->assertSame('Monsoon', $this->price($p, 1, [], 'shared', 'INR', '2027-09-30')->meta['season']);   // last day counts
        $this->assertSame(14000.0, $this->price($p, 1, [], 'shared', 'INR', '2028-01-01')->subtotalInr);       // window crosses the new year
        $this->assertSame(1.0, $this->price($p, 1, [], 'shared', 'INR', '2027-10-01')->subtotalInr);           // no window: the package's standard price
    }

    public function test_the_season_decides_the_twin_amount_too(): void
    {
        $p = $this->package(1);
        TourPackageSeason::create(['tour_package_id' => $p->id, 'season_name' => 'Peak', 'start_date' => '2027-12-01', 'end_date' => '2028-01-15', 'price' => 20000]);
        $this->assertSame(30000.0, $this->price($p, 2, [], 'shared', 'INR', '2027-12-25')->subtotalInr);   // 20,000 + 50% of 20,000
    }

    public function test_no_price_at_all_is_refused(): void
    {
        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('no price');
        $this->price($this->package(0), 1);
    }

    // ---------------------------------------------------------------------------- currency

    public function test_prices_are_converted_with_the_saved_rate_and_the_rate_is_returned(): void
    {
        ExchangeRate::create(['currency' => 'USD', 'rate' => '0.012', 'rate_date' => '2026-12-08', 'fetched_at' => now()]);
        $b = $this->price($this->package(), 2, [4], 'shared', 'USD');   // 10,000 + 5,000 = 15,000 INR

        $this->assertSame('USD', $b->currency);
        $this->assertSame(0.012, $b->exchangeRate);
        $this->assertSame([120.0, 60.0, 0.0], array_column($b->lines, 'price'));
        $this->assertSame(180.0, $b->subtotal);
        $this->assertSame(9.0, $b->gstAmount);
        $this->assertSame(189.0, $b->total);
        $this->assertSame(15000.0, $b->subtotalInr);   // the INR figures stay for the record
    }

    public function test_the_lines_always_add_up_to_the_subtotal(): void
    {
        ExchangeRate::create(['currency' => 'EUR', 'rate' => '0.0109', 'rate_date' => '2026-12-08', 'fetched_at' => now()]);
        $b = $this->price($this->package(9999), 3, [1], 'shared', 'EUR');
        $this->assertEqualsWithDelta($b->subtotal, array_sum(array_column($b->lines, 'price')), 0.001);
    }

    public function test_an_unsupported_currency_is_refused(): void
    {
        $this->expectException(\DomainException::class);
        $this->price($this->package(), 1, [], 'shared', 'XYZ');
    }
}

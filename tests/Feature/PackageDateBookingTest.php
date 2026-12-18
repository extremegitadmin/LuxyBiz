<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\ExchangeRate;
use App\Models\TourPackage;
use App\Models\User;
use App\Services\Bookings\BookingEngine;
use Database\Seeders\CatalogueDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\MakesCatalogue;
use Tests\TestCase;

/** Client: the travel date comes from the package's seasons. No tour, no departure, no seat limit; booking closes N days before the trip. */
class PackageDateBookingTest extends TestCase
{
    use MakesCatalogue, RefreshDatabase;

    private TourPackage $pkg;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-18 10:00:00');
        $this->seed(CatalogueDemoSeeder::class);
        $this->pkg = TourPackage::where('slug', 'demo-munnar-mist')->first();   // seasons run from 2026-10-01 to 2027-09-30
        ExchangeRate::create(['currency' => 'USD', 'rate' => '0.012', 'rate_date' => '2026-12-17', 'fetched_at' => now()]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function gold()
    {
        return $this->pkg->tiers()->where('name', 'like', 'Gold%')->first();
    }

    private function quote(string $date, int $adults = 1, array $kids = [], string $cur = 'INR', ?string $type = null)
    {
        return app(BookingEngine::class)->quoteByDates($this->pkg, $date, $adults, $kids, 'shared', $cur, false, $type, $this->gold());
    }

    private function data(string $date, array $travelers, array $extra = []): array
    {
        return $extra + [
            'tour_package_id' => $this->pkg->id, 'tour_package_tier_id' => $this->gold()->id, 'travel_start_date' => $date,
            'currency' => 'INR', 'travelers' => $travelers,
        ];
    }

    private function customer(): User
    {
        return User::factory()->create(['email' => 'c' . uniqid() . '@example.test']);
    }

    public function test_the_price_follows_the_season_of_the_chosen_date(): void
    {
        $this->assertSame(28500.0, $this->quote('2027-02-10')->subtotal);   // Winter 26,000 + 2,500
        $this->assertSame(32000.0, $this->quote('2027-01-02')->subtotal);   // Peak 26,000 + 6,000
        $this->assertSame(26000.0, $this->quote('2027-07-15')->subtotal);   // Monsoon, no add-on
        $this->assertNull($this->quote('2027-07-15')->seatsLeft);           // no seat limit
    }

    public function test_a_date_outside_every_season_is_refused(): void
    {
        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('inside one of its seasons');
        $this->quote('2027-11-20');
    }

    public function test_past_today_and_inside_the_cutoff_are_refused(): void
    {
        foreach (['2026-12-17' => 'passed', '2026-12-18' => 'passed', '2026-12-22' => 'closed 5 days'] as $d => $word) {
            try {
                $this->quote($d);
                $this->fail($d . ' must be refused');
            } catch (\DomainException $e) {
                $this->assertStringContainsString($word, $e->getMessage(), $d);
            }
        }
        $this->assertSame(32000.0, $this->quote('2026-12-23')->subtotal);   // exactly 5 days ahead is allowed (Peak season)
    }

    public function test_the_cutoff_can_be_set_per_package_and_per_season(): void
    {
        $this->pkg->update(['booking_cutoff_days' => 10]);
        $this->assertSame(32000.0, $this->quote('2026-12-28')->subtotal);
        $this->expectException(\DomainException::class);
        $this->quote('2026-12-27');   // 9 days
    }

    public function test_the_season_cutoff_beats_the_package_cutoff(): void
    {
        $this->pkg->update(['booking_cutoff_days' => 10]);
        $this->pkg->seasons()->where('name', 'like', 'Peak%')->update(['booking_cutoff_days' => 40]);
        try {
            $this->quote('2027-01-20');   // Winter (package rule, 10 days): allowed
            $this->assertTrue(true);
            $this->quote('2026-12-30');   // Peak: needs 40 days
            $this->fail('peak season needs 40 days');
        } catch (\DomainException $e) {
            $this->assertStringContainsString('40 days', $e->getMessage());
        }
    }

    public function test_a_draft_package_is_not_bookable(): void
    {
        $this->pkg->update(['status' => 'draft']);
        $this->expectException(\DomainException::class);
        $this->quote('2027-02-10');
    }

    public function test_the_booking_is_created_without_a_tour_or_departure(): void
    {
        $b = app(BookingEngine::class)->create($this->data('2027-02-10', [
            ['full_name' => 'Asha One', 'type' => 'adult'], ['full_name' => 'Ben Two', 'type' => 'adult'], ['full_name' => 'Kid', 'type' => 'child', 'age' => 8],
        ], ['booking_type' => 'family']), 'web', $this->customer())->fresh();

        $this->assertNull($b->tour_id);
        $this->assertNull($b->tour_departure_id);
        $this->assertSame('2027-02-10', Carbon::parse($b->tour_date)->toDateString());
        $this->assertSame('2027-02-10', Carbon::parse($b->travel_start_date)->toDateString());
        $this->assertSame('2027-02-14', Carbon::parse($b->travel_end_date)->toDateString());   // 5 days
        $this->assertSame('Gold Premium', $b->package_tier);
        $this->assertSame('Winter', $b->season_name);
        $this->assertSame('family', $b->booking_type);
        $this->assertSame(28500.0, (float) $b->first_adult_price_inr);
        $this->assertSame(28500.0 * 2 + 19950.0, (float) $b->subtotal);          // two adults and a child at 70%
        $this->assertSame('Munnar Mist and Backwaters', $b->displayTitle());
        $this->assertSame(['28500.00', '28500.00', '19950.00'], $b->travelers()->orderBy('id')->pluck('price')->all());
        $this->assertSame('2027-02-10', Carbon::parse($b->travelers()->first()->tour_date)->toDateString());
    }

    public function test_a_failed_date_booking_leaves_nothing_behind(): void
    {
        try {
            app(BookingEngine::class)->create($this->data('2027-11-20', [['full_name' => 'A', 'type' => 'adult']]), 'web', $this->customer());
            $this->fail('outside the seasons');
        } catch (\DomainException) {
        }
        $this->assertSame(0, Booking::count());
    }

    public function test_a_date_booking_with_neither_dates_nor_a_departure_is_a_validation_error(): void
    {
        $v = \Validator::make(['travelers' => [['full_name' => 'A']]], BookingEngine::rules());
        $this->assertTrue($v->errors()->has('tour_id'));
        $v2 = \Validator::make(['travel_start_date' => '2027-02-10', 'tour_package_id' => 1, 'travelers' => [['full_name' => 'A']]], BookingEngine::rules());
        $this->assertFalse($v2->errors()->has('tour_id'));
    }

    public function test_the_booking_page_and_lists_show_for_a_booking_without_a_tour(): void
    {
        $b = app(BookingEngine::class)->create($this->data('2027-02-10', [['full_name' => 'Asha One', 'type' => 'adult']]), 'web', $this->customer());
        $staff = $this->userWith(['admin.bookings.view', 'admin.cancellations.view', 'admin.assisted.view', 'admin.customers.view'], 'st@example.test', 'Staff');
        $this->actingAs($staff)->get(route('admin.bookings.show', $b))->assertOk()->assertSee('Munnar Mist and Backwaters');
    }

    use \Tests\Concerns\SignsInAsStaff;
}

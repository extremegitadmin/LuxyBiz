<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\CancellationRequest;
use App\Models\ExchangeRate;
use Database\Seeders\CatalogueDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** The website's LuxyBackendApi contract (js/luxy-api.js): shapes, season prices, GST, currency, cut-off and privacy. */
class SiteApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-18 10:00:00');
        $this->seed(CatalogueDemoSeeder::class);
        $this->artisan('cancellation:apply-client-rules')->assertSuccessful();   // the client's refund tiers
        ExchangeRate::create(['currency' => 'USD', 'rate' => '0.012', 'rate_date' => '2026-12-17', 'fetched_at' => now()]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function req(array $over = []): array
    {
        return array_replace_recursive([
            'packageId' => 'demo-munnar-mist', 'tier' => 'gold', 'startDate' => '2027-02-10', 'endDate' => '2027-02-14', 'currency' => 'INR',
            'travellers' => ['adults' => 2, 'children' => 0, 'childAges' => [], 'accommodationMode' => 'shared', 'travellerType' => 'couple'],
            'insurancePlan' => 'none',
        ], $over);
    }

    private function submitBody(string $quoteId, array $over = []): array
    {
        return $over + [
            'quoteId' => $quoteId, 'contact' => ['name' => 'Meera Nair', 'email' => 'meera@example.test', 'phone' => '9876543210'],
            'travellers' => ['details' => [['type' => 'adult', 'name' => 'Meera Nair'], ['type' => 'adult', 'name' => 'Arun Nair']]],
            'notes' => 'Vegetarian meals',
        ];
    }

    public function test_booking_rules(): void
    {
        $r = $this->getJson('/api/site/packages/demo-munnar-mist/booking-rules')->assertOk()->json();
        $this->assertSame(5, $r['cutoffDays']);
        $this->assertSame([], $r['unavailableDates']);
        $this->assertCount(5, $r['seasons']);
        $this->getJson('/api/site/packages/nope/booking-rules')->assertNotFound();
    }

    public function test_quote_shape_price_and_gst_for_a_couple_in_winter(): void
    {
        $r = $this->postJson('/api/site/quote', $this->req())->assertOk()->json();
        $this->assertTrue($r['available']);
        $this->assertNotEmpty($r['quoteId']);
        $this->assertSame('Winter', $r['season']);
        $this->assertSame('INR', $r['pricing']['currency']);
        $this->assertSame(57000.0, (float) $r['pricing']['packageSubtotal']);   // 28,500 x 2
        $this->assertSame(5.0, (float) $r['pricing']['gstPercent']);
        $this->assertSame(2850.0, (float) $r['pricing']['gstAmount']);
        $this->assertSame(59850.0, (float) $r['pricing']['total']);
        $this->assertSame(['mode' => 'shared', 'rooms' => 1, 'label' => '1 room'], $r['accommodation']);
        $this->assertSame(5, $r['cutoffDays']);
        $this->assertContains('Airfare is excluded.', $r['notes']);
        $this->assertSame('2027-02-14', $r['dates']['end']);
        $this->assertArrayNotHasKey('insuranceAmount', $r['pricing']);   // client: no insurance
    }

    public function test_quote_in_usd_and_for_a_family_with_a_child(): void
    {
        $usd = $this->postJson('/api/site/quote', $this->req(['currency' => 'USD']))->json();
        $this->assertSame('USD', $usd['pricing']['currency']);
        $this->assertSame(round(59850 * 0.012, 2), (float) $usd['pricing']['total'], '', 0.05);

        $fam = $this->postJson('/api/site/quote', $this->req(['travellers' => ['children' => 1, 'childAges' => [8], 'travellerType' => 'family']]))->json();
        $this->assertSame(76950.0, (float) $fam['pricing']['packageSubtotal']);   // 28,500 x 2 + 19,950 (30% off)
        $this->assertSame('family', $fam['bookingType']);
    }

    public function test_the_tier_names_map_and_a_wellness_package_needs_no_tier(): void
    {
        $silver = $this->postJson('/api/site/quote', $this->req(['tier' => 'silver', 'travellers' => ['adults' => 1, 'travellerType' => 'single']]))->json();
        $this->assertSame(20500.0, (float) $silver['pricing']['packageSubtotal']);   // 18,000 + 2,500
        $plat = $this->postJson('/api/site/quote', $this->req(['tier' => 'platinum', 'travellers' => ['adults' => 1, 'travellerType' => 'single']]))->json();
        $this->assertSame(40500.0, (float) $plat['pricing']['packageSubtotal']);

        $w = $this->postJson('/api/site/quote', $this->req(['packageId' => 'demo-ayurveda-retreat', 'tier' => null, 'startDate' => '2027-03-01', 'travellers' => ['adults' => 1, 'travellerType' => 'single']]))->json();
        $this->assertTrue($w['available']);
        $this->assertSame(45000.0, (float) $w['pricing']['packageSubtotal']);

        $noTier = $this->postJson('/api/site/quote', $this->req(['tier' => '']))->json();
        $this->assertFalse($noTier['available']);
        $this->assertSame('Choose a package tier.', $noTier['unavailableReason']);
    }

    public function test_unavailable_answers_keep_the_shape(): void
    {
        $cases = [
            'outside seasons' => [['startDate' => '2027-11-20'], 'inside one of its seasons'],
            'inside cut-off' => [['startDate' => '2026-12-21'], 'closed 5 days'],
            'unknown package' => [['packageId' => 'nope'], 'not available'],
            'seven travellers' => [['travellers' => ['adults' => 7, 'travellerType' => null]], 'contact customer support'],
            'child age missing' => [['travellers' => ['children' => 1, 'childAges' => [], 'travellerType' => 'family']], 'age of each child'],
        ];
        foreach ($cases as $name => [$over, $word]) {
            $r = $this->postJson('/api/site/quote', $this->req($over))->assertOk()->json();
            $this->assertFalse($r['available'], $name);
            $this->assertNull($r['quoteId'], $name);
            $this->assertStringContainsString($word, $r['unavailableReason'], $name);
            $this->assertArrayHasKey('total', $r['pricing'], $name);
            $this->assertArrayHasKey('cutoffDays', $r, $name);
        }
    }

    public function test_the_quote_validates_its_input(): void
    {
        $this->postJson('/api/site/quote', ['packageId' => 'demo-munnar-mist'])->assertStatus(422);
        $this->postJson('/api/site/quote', $this->req(['startDate' => '10/02/2027']))->assertStatus(422);
    }

    public function test_a_promo_code_is_never_honoured_until_the_promo_rules_exist(): void
    {
        $r = $this->postJson('/api/site/quote', $this->req(['promoCode' => 'LUXY10']))->json();
        $this->assertFalse($r['promo']['valid']);
        $this->assertSame(59850.0, (float) $r['pricing']['total']);
        $this->assertArrayNotHasKey('discountAmount', $r['pricing']);
    }

    public function test_submit_creates_a_booking_and_details_come_back(): void
    {
        $q = $this->postJson('/api/site/quote', $this->req())->json();
        $res = $this->postJson('/api/site/bookings', $this->submitBody($q['quoteId']))->assertCreated()->json();
        $this->assertTrue($res['accepted']);
        $ref = $res['bookingId'];

        $b = Booking::where('reference', $ref)->first();
        $this->assertNull($b->tour_id);
        $this->assertSame('web', $b->source);
        $this->assertSame(59850.0, (float) $b->total_amount);
        $this->assertSame('pending', $b->status);
        $this->assertStringContainsString('Vegetarian meals', $b->notes);

        $d = $this->postJson('/api/site/bookings/details', ['bookingReference' => $ref, 'email' => 'MEERA@example.test'])->assertOk()->json();
        $this->assertSame($ref, $d['reference']);
        $this->assertSame('Gold Premium', $d['tierName']);
        $this->assertSame(['name' => 'Munnar Mist and Backwaters', 'days' => 5, 'nights' => 4], $d['package']);
        $this->assertSame(['start' => '2027-02-10', 'end' => '2027-02-14'], $d['dates']);
        $this->assertSame('Booking request received', $d['bookingStatus']);
        $this->assertSame(2, $d['travellers']['adults']);
        $this->assertSame(0, $d['travellers']['children']);
        $this->assertSame('Winter', $d['season']['name']);
        $this->assertSame(59850.0, (float) $d['pricing']['total']);
        $this->assertSame('unpaid', $d['payment']['status']);
    }

    public function test_submit_refuses_a_tampered_expired_or_stale_quote(): void
    {
        $q = $this->postJson('/api/site/quote', $this->req())->json();
        $this->postJson('/api/site/bookings', $this->submitBody('garbage'))->assertStatus(422)->assertJson(['reason' => 'quote_invalid']);

        Carbon::setTestNow('2026-12-18 10:31:00');
        $this->postJson('/api/site/bookings', $this->submitBody($q['quoteId']))->assertStatus(422)->assertJson(['reason' => 'quote_expired']);

        Carbon::setTestNow('2026-12-18 10:00:00');
        $usd = $this->postJson('/api/site/quote', $this->req(['currency' => 'USD']))->json();
        ExchangeRate::where('currency', 'USD')->update(['rate' => '0.013', 'fetched_at' => now()]);
        $r = $this->postJson('/api/site/bookings', $this->submitBody($usd['quoteId']))->assertStatus(422)->assertJson(['reason' => 'price_changed'])->json();
        $this->assertNotEmpty($r['newTotal']);
        $this->assertSame(0, Booking::count());
    }

    public function test_a_booking_is_only_visible_with_the_right_email(): void
    {
        $q = $this->postJson('/api/site/quote', $this->req())->json();
        $ref = $this->postJson('/api/site/bookings', $this->submitBody($q['quoteId']))->json('bookingId');

        $wrong = $this->postJson('/api/site/bookings/details', ['bookingReference' => $ref, 'email' => 'other@example.test']);
        $none = $this->postJson('/api/site/bookings/details', ['bookingReference' => 'LB-000000-XXXX', 'email' => 'other@example.test']);
        $wrong->assertNotFound();
        $this->assertSame($none->json(), $wrong->json());
        $this->postJson('/api/site/bookings/cancel', ['bookingReference' => $ref, 'email' => 'other@example.test', 'quoteId' => 'x'])->assertNotFound();
    }

    public function test_cancellation_quote_and_request_use_the_client_tiers(): void
    {
        $q = $this->postJson('/api/site/quote', $this->req(['startDate' => '2027-02-10']))->json();
        $ref = $this->postJson('/api/site/bookings', $this->submitBody($q['quoteId']))->json('bookingId');
        $id = ['bookingReference' => $ref, 'email' => 'meera@example.test'];

        // Unpaid booking: nothing to refund, but the percent is the client's (more than 30 days = 90% refund = 10% fee).
        $c = $this->postJson('/api/site/bookings/cancellation-quote', $id)->assertOk()->json();
        $this->assertTrue($c['eligible']);
        $this->assertSame(10, $c['fee']['percent']);
        $this->assertSame('INR', $c['refund']['currency']);
        $this->assertSame('7–10 business days after approval', $c['processingTime']);
        $this->assertSame(['packageName' => 'Munnar Mist and Backwaters', 'startDate' => '2027-02-10', 'endDate' => '2027-02-14'], $c['booking']);

        $this->postJson('/api/site/bookings/cancel', $id + ['quoteId' => 'garbage'])->assertStatus(422);
        $ok = $this->postJson('/api/site/bookings/cancel', $id + ['quoteId' => $c['quoteId'], 'reason' => 'Plans changed'])->assertCreated()->json();
        $this->assertTrue($ok['accepted']);
        $this->assertSame('pending_review', $ok['status']);
        $this->assertSame(1, CancellationRequest::count());
        $this->assertSame('customer', CancellationRequest::first()->source);

        $again = $this->postJson('/api/site/bookings/cancellation-quote', $id)->json();
        $this->assertFalse($again['eligible']);
        $this->assertNull($again['quoteId']);
    }

    public function test_a_cancellation_quote_cannot_be_used_for_another_booking(): void
    {
        $make = function (string $mail) {
            $q = $this->postJson('/api/site/quote', $this->req())->json();

            return $this->postJson('/api/site/bookings', $this->submitBody($q['quoteId'], ['contact' => ['name' => 'P Q', 'email' => $mail]]))->json('bookingId');
        };
        $a = $make('a@example.test');
        $b = $make('b@example.test');
        $quoteA = $this->postJson('/api/site/bookings/cancellation-quote', ['bookingReference' => $a, 'email' => 'a@example.test'])->json('quoteId');

        $this->postJson('/api/site/bookings/cancel', ['bookingReference' => $b, 'email' => 'b@example.test', 'quoteId' => $quoteA])->assertStatus(422);
        $this->assertSame(0, CancellationRequest::count());
        Carbon::setTestNow('2026-12-18 10:31:00');
        $this->postJson('/api/site/bookings/cancel', ['bookingReference' => $a, 'email' => 'a@example.test', 'quoteId' => $quoteA])->assertStatus(422);
    }

    public function test_cancellation_percent_follows_the_days_left(): void
    {
        foreach ([['2027-02-10', 10], ['2027-01-05', 25]] as [$start, $fee]) {   // 54 days left = 90% refund; 18 days = 75% refund
            $q = $this->postJson('/api/site/quote', $this->req(['startDate' => $start]))->json();
            $ref = $this->postJson('/api/site/bookings', $this->submitBody($q['quoteId'], ['contact' => ['name' => 'M N', 'email' => 'm' . $fee . '@example.test']]))->json('bookingId');
            $c = $this->postJson('/api/site/bookings/cancellation-quote', ['bookingReference' => $ref, 'email' => 'm' . $fee . '@example.test'])->json();
            $this->assertSame($fee, $c['fee']['percent'], $start);
        }
    }

    public function test_exchange_rates_and_currency_preference(): void
    {
        $r = $this->getJson('/api/site/exchange-rates')->assertOk()->json();
        $this->assertSame('INR', $r['base']);
        $this->assertSame(1.0, (float) $r['rates']['INR']);
        $this->assertSame(0.012, (float) $r['rates']['USD']);
        $this->assertSame('2026-12-17', $r['date']);

        $this->postJson('/api/site/currency-preference', ['country' => 'in', 'currency' => 'eur'])->assertOk()->assertJson(['saved' => true, 'country' => 'IN', 'currency' => 'EUR']);
        $this->postJson('/api/site/currency-preference', ['country' => 'IN', 'currency' => 'XYZ'])->assertStatus(422);
    }

    public function test_the_api_does_not_need_a_csrf_token(): void
    {
        $this->withMiddleware();
        $this->postJson('/api/site/quote', $this->req())->assertOk();
    }
}

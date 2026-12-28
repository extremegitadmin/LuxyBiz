<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\ExchangeRate;
use App\Models\Promocode;
use App\Models\User;
use App\Services\Site\PromoCodeCheck;
use Database\Seeders\CatalogueDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** Promo codes from Admin > Promocode: name = the code, price = a fixed INR amount off the package price (before GST), active only. */
class PromoCodeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-23 10:00:00');
        $this->seed(CatalogueDemoSeeder::class);
        ExchangeRate::create(['currency' => 'USD', 'rate' => '0.012', 'rate_date' => '2026-12-22', 'fetched_at' => now()]);
        $admin = new User(['name' => 'Boss', 'email' => 'boss@luxy.test', 'password' => 'secret123']);
        $admin->forceFill(['is_super' => true, 'is_active' => true])->save();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function quote(string $promo = '', string $currency = 'INR'): array
    {
        return $this->postJson('/api/site/quote', [
            'packageId' => 'demo-kerala-coast', 'tier' => 'silver-comfort', 'startDate' => '2027-03-10', 'currency' => $currency, 'promoCode' => $promo,
            'travellers' => ['adults' => 1, 'children' => 0, 'childAges' => [], 'accommodationMode' => 'shared', 'travellerType' => 'single'],
        ])->assertOk()->json();
    }

    private function code(string $name = 'PM001', float $price = 1000, bool $active = true): Promocode
    {
        return Promocode::create(['name' => $name, 'price' => $price, 'is_active' => $active]);
    }

    public function test_an_active_code_takes_the_fixed_amount_off_before_gst(): void
    {
        $plain = $this->quote()['pricing'];
        $this->code('PM001', 1000);
        $q = $this->quote('pm001');           // not case sensitive

        $this->assertTrue($q['promo']['valid']);
        $p = $q['pricing'];
        $this->assertEquals(1000.00, $p['discountAmount']);
        $this->assertEquals($plain['packageSubtotal'], $p['packageSubtotal']);                       // list price unchanged
        $gst = round(($plain['packageSubtotal'] - 1000) * $plain['gstPercent'] / 100, 2);
        $this->assertEquals($gst, $p['gstAmount']);                                                  // GST is on the reduced amount
        $this->assertEquals(round($plain['packageSubtotal'] - 1000 + $gst, 2), $p['total']);
        $this->assertEquals($plain['total'], $p['originalTotal']);
    }

    public function test_an_inactive_or_unknown_code_changes_nothing(): void
    {
        $this->code('OFF1', 500, false);
        $plain = $this->quote()['pricing']['total'];

        foreach (['OFF1', 'NOPE'] as $c) {
            $q = $this->quote($c);
            $this->assertFalse($q['promo']['valid']);
            $this->assertSame(PromoCodeCheck::NOT_VALID, $q['promo']['message']);
            $this->assertEquals($plain, $q['pricing']['total']);
        }
    }

    public function test_a_zero_amount_code_is_not_valid(): void
    {
        $this->code('ZERO', 0);
        $this->assertFalse($this->quote('ZERO')['promo']['valid']);
    }

    public function test_the_discount_never_goes_below_zero(): void
    {
        $this->code('HUGE', 99999999);
        $p = $this->quote('HUGE')['pricing'];
        $this->assertEquals($p['packageSubtotal'], $p['discountAmount']);
        $this->assertEquals(0, $p['gstAmount']);
        $this->assertEquals(0, $p['total']);
    }

    public function test_the_inr_amount_is_converted_to_the_chosen_currency(): void
    {
        $this->code('PM001', 1000);
        $p = $this->quote('PM001', 'USD')['pricing'];
        $this->assertEquals(12.00, $p['discountAmount']);          // 1000 INR x 0.012
        $this->assertEquals('USD', $p['currency']);
    }

    public function test_the_saved_booking_has_the_discounted_total_and_the_promo(): void
    {
        $this->code('PM001', 1000);
        $plain = $this->quote()['pricing'];
        $q = $this->quote('PM001');

        $r = $this->postJson('/api/site/bookings', [
            'quoteId' => $q['quoteId'], 'contact' => ['name' => 'Meera Nair', 'email' => 'meera@example.test', 'phone' => '9876543210'],
            'travellers' => ['details' => [['type' => 'adult', 'name' => 'Meera Nair']]],
        ])->assertCreated()->json();

        $b = Booking::query()->latest('id')->firstOrFail();
        $this->assertSame('PM001', $b->promo_code);
        $this->assertEquals(1000.00, (float) $b->promo_discount);
        $this->assertEquals(round($plain['packageSubtotal'] - 1000, 2), (float) $b->subtotal);
        $this->assertEquals($q['pricing']['gstAmount'], (float) $b->gst_amount);
        $this->assertEquals($q['pricing']['total'], (float) $b->total_amount);
        $this->assertEquals($b->total_amount, $b->travelers()->count() ? round((float) $b->subtotal + (float) $b->gst_amount, 2) : 0);
        $this->assertEquals((float) $b->subtotal, round((float) $b->travelers()->sum('price'), 2));   // traveller prices add up to what was paid
        $this->assertSame('PM001', $b->price_breakdown['promo']['code']);
    }

    public function test_a_code_switched_off_after_the_quote_is_not_applied_to_the_booking(): void
    {
        $row = $this->code('PM001', 1000);
        $q = $this->quote('PM001');
        $row->update(['is_active' => false]);

        $this->postJson('/api/site/bookings', [
            'quoteId' => $q['quoteId'], 'contact' => ['name' => 'Meera Nair', 'email' => 'meera@example.test', 'phone' => '9876543210'],
            'travellers' => ['details' => [['type' => 'adult', 'name' => 'Meera Nair']]],
        ]);

        // The price differs from the quote now, so the customer is told instead of being charged a different amount.
        $this->assertSame(0, Booking::query()->where('promo_code', 'PM001')->count());
    }

    public function test_a_booking_without_a_code_has_no_promo(): void
    {
        $q = $this->quote();
        $this->postJson('/api/site/bookings', [
            'quoteId' => $q['quoteId'], 'contact' => ['name' => 'Meera Nair', 'email' => 'meera@example.test', 'phone' => '9876543210'],
            'travellers' => ['details' => [['type' => 'adult', 'name' => 'Meera Nair']]],
        ])->assertCreated();
        $b = Booking::query()->latest('id')->firstOrFail();
        $this->assertNull($b->promo_code);
        $this->assertEquals(0, (float) $b->promo_discount);
    }
}

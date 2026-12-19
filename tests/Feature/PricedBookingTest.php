<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\CancellationRequest;
use App\Models\ExchangeRate;
use App\Models\PaymentSetting;
use App\Models\Tour;
use App\Models\TourDeparture;
use App\Models\TourPackage;
use App\Models\User;
use App\Services\Bookings\BookingEngine;
use App\Services\Cancellations\CancellationDecisionService;
use App\Services\Cancellations\TravelerCancellationService;
use App\Services\Payments\Gateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesCatalogue;
use Tests\Concerns\SignsInAsStaff;
use Tests\TestCase;

/** A booking priced by package keeps everything the client asked for, and the website quote shows the same numbers. */
class PricedBookingTest extends TestCase
{
    use MakesCatalogue, RefreshDatabase, SignsInAsStaff;

    private Tour $tour;
    private TourDeparture $dep;
    private TourPackage $pkg;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tour = Tour::create(['title' => 'Kerala Wellness', 'slug' => 'k-' . uniqid(), 'base_price' => 1, 'currency' => 'INR', 'status' => 'published', 'duration_days' => '5 Days']);
        $this->dep = TourDeparture::create(['tour_id' => $this->tour->id, 'departs_on' => '2027-02-10', 'capacity' => null, 'status' => 'open']);
        $this->pkg = $this->catalogue(['Gold' => 9000])['package'];                                    // one tier: no choice needed
        $this->season($this->pkg, 'Winter', '2027-01-01', '2027-03-31', 1000);                          // adult price on 10 Feb = 9,000 + 1,000
        ExchangeRate::create(['currency' => 'USD', 'rate' => '0.012', 'rate_date' => '2026-12-08', 'fetched_at' => now()]);
        \Illuminate\Support\Carbon::setTestNow('2026-12-09 10:00:00');
    }

    protected function tearDown(): void
    {
        \Illuminate\Support\Carbon::setTestNow();
        parent::tearDown();
    }

    private function customer(): User
    {
        return User::query()->where('email', 'olivia@example.com')->first() ?? User::forceCreate(['name' => 'Olivia Bennett', 'email' => 'olivia@example.com', 'password' => bcrypt('x'), 'phone' => '+1 555 010 4242']);
    }

    private function data(array $travelers, array $extra = []): array
    {
        return $extra + [
            'tour_id' => $this->tour->id, 'tour_departure_id' => $this->dep->id, 'tour_package_id' => $this->pkg->id,
            'room_mode' => 'shared', 'currency' => 'USD', 'travelers' => $travelers,
        ];
    }

    private function adult(string $n): array
    {
        return ['full_name' => $n, 'type' => 'adult'];
    }

    private function child(string $n, int $age): array
    {
        return ['full_name' => $n, 'type' => 'child', 'age' => $age];
    }

    public function test_the_booking_keeps_dates_tier_room_mode_guests_price_gst_currency_and_rate(): void
    {
        $b = app(BookingEngine::class)->create($this->data([$this->adult('A One'), $this->adult('B Two'), $this->child('C Kid', 7)]), 'web', $this->customer());

        $this->assertSame('2027-02-10', $b->travel_start_date->toDateString());
        $this->assertSame('2027-02-14', $b->travel_end_date->toDateString());   // 5 days
        $this->assertSame('Gold', $b->package_tier);
        $this->assertSame($this->pkg->id, $b->tour_package_id);
        $this->assertSame('family', $b->booking_type);
        $this->assertSame($this->pkg->tiers()->first()->id, $b->tour_package_tier_id);
        $this->assertSame('shared', $b->room_mode);
        $this->assertSame(2, $b->adults_count);
        $this->assertSame(1, $b->children_count);
        $this->assertSame([7], $b->children_ages);
        $this->assertSame('Winter', $b->season_name);          // the season, not the package's standard price
        $this->assertSame('10000.00', $b->first_adult_price_inr);
        $this->assertSame('27000.00', $b->price_inr);   // 10,000 + 10,000 + 7,000 (child 6 to 12: 30% off)
        $this->assertSame('5.00', $b->gst_rate);
        $this->assertSame('USD', $b->currency);
        $this->assertSame('0.01200000', $b->exchange_rate);
        $this->assertSame('2026-12-08', $b->exchange_rate_date->toDateString());
        $this->assertSame('2027-02-10', $b->tour_date->toDateString());
        $this->assertSame(3, $b->travelers_count);
        $this->assertSame('324.00', $b->subtotal);
        $this->assertSame('16.20', $b->gst_amount);
        $this->assertSame('340.20', $b->total_amount);
        $this->assertSame('pending', $b->status);
        $this->assertNotEmpty($b->price_breakdown['lines']);
    }

    public function test_each_traveler_keeps_their_type_age_and_own_price(): void
    {
        $b = app(BookingEngine::class)->create($this->data([$this->adult('A One'), $this->adult('B Two'), $this->child('C Kid', 7)]), 'web', $this->customer());

        $rows = $b->travelers()->orderBy('id')->get();
        $this->assertSame(['adult', 'adult', 'child'], $rows->pluck('type')->all());
        $this->assertSame([null, null, 7], $rows->pluck('age')->all());
        $this->assertSame(['120.00', '120.00', '84.00'], $rows->pluck('price')->all());   // adult, adult, child with 30% off
        $this->assertTrue($rows[0]->is_lead);
    }

    public function test_the_room_choice_is_kept_but_does_not_change_the_price(): void
    {
        $b = app(BookingEngine::class)->create($this->data([$this->adult('A'), $this->adult('B')], ['room_mode' => 'private']), 'web', $this->customer());
        $this->assertSame('private', $b->room_mode);
        $this->assertSame('240.00', $b->subtotal);   // a couple: adult price x 2
        $this->assertSame('couple', $b->booking_type);
    }

    public function test_the_chosen_type_is_checked_and_kept(): void
    {
        $b = app(BookingEngine::class)->create($this->data([$this->adult('A')], ['booking_type' => 'single']), 'web', $this->customer());
        $this->assertSame('single', $b->booking_type);
        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('exactly two adults');
        app(BookingEngine::class)->create($this->data([$this->adult('A'), $this->adult('B'), $this->adult('C')], ['booking_type' => 'couple']), 'web', $this->customer());
    }

    public function test_a_group_booking_keeps_the_discount_and_each_travellers_discounted_price(): void
    {
        $t = array_map(fn ($n) => $this->adult('P' . $n), range(1, 6));
        $b = app(BookingEngine::class)->create($this->data($t, ['currency' => 'INR', 'booking_type' => 'group', 'group_discount_percent' => 10]), 'web', $this->customer());
        $this->assertSame('group', $b->booking_type);
        $this->assertSame('10.00', $b->group_discount_percent);
        $this->assertSame('54000.00', $b->subtotal);   // 6 x 10,000 less 10%
        $this->assertSame(['9000.00'], $b->travelers()->pluck('price')->unique()->values()->all());
    }

    public function test_a_child_under_6_is_free_on_the_booking(): void
    {
        $b = app(BookingEngine::class)->create($this->data([$this->adult('A'), $this->child('K', 4)], ['currency' => 'INR']), 'web', $this->customer());
        $this->assertSame('10000.00', $b->subtotal);
        $this->assertSame(['10000.00', '0.00'], $b->travelers()->orderBy('id')->pluck('price')->all());
    }

    public function test_inr_bookings_use_rate_one(): void
    {
        $b = app(BookingEngine::class)->create($this->data([$this->adult('A')], ['currency' => 'INR']), 'web', $this->customer());
        $this->assertSame('INR', $b->currency);
        $this->assertSame('1.00000000', $b->exchange_rate);
        $this->assertSame('10000.00', $b->subtotal);
        $this->assertSame('10500.00', $b->total_amount);
    }

    public function test_no_insurance_is_charged_because_none_is_offered(): void
    {
        $b = app(BookingEngine::class)->create($this->data([$this->adult('A')], ['insurance_selected' => true]), 'web', $this->customer());
        $this->assertSame('0.00', $b->insurance_amount);
        $this->assertFalse((bool) $b->insurance_selected);
        $this->assertSame('126.00', $b->total_amount);   // 120 + 6 GST
    }

    public function test_insurance_can_be_switched_back_on_in_the_settings(): void
    {
        config(['booking.insurance_enabled' => true]);
        $b = app(BookingEngine::class)->create($this->data([$this->adult('A')], ['insurance_selected' => true]), 'web', $this->customer());
        $this->assertSame('85.00', $b->insurance_amount);
        $this->assertSame('211.00', $b->total_amount);   // 120 + 6 GST + 85 insurance
    }

    public function test_the_lead_must_be_an_adult(): void
    {
        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('first traveler must be an adult');
        app(BookingEngine::class)->create($this->data([$this->child('K', 5), $this->adult('A')]), 'web', $this->customer());
    }

    public function test_a_child_needs_an_age(): void
    {
        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('age');
        app(BookingEngine::class)->create($this->data([$this->adult('A'), ['full_name' => 'K', 'type' => 'child']]), 'web', $this->customer());
    }

    public function test_a_failed_booking_leaves_nothing_behind(): void
    {
        try {
            app(BookingEngine::class)->create($this->data([$this->adult('A'), $this->child('K1', 18)]), 'web', $this->customer());
            $this->fail('age 18 must be entered as an adult');
        } catch (\DomainException) {
        }
        $this->assertSame(0, Booking::count());
    }

    public function test_a_package_that_is_not_published_is_refused(): void
    {
        $this->pkg->update(['status' => 'draft']);
        $this->expectException(\DomainException::class);
        app(BookingEngine::class)->create($this->data([$this->adult('A')]), 'web', $this->customer());
    }

    public function test_a_package_with_several_tiers_needs_the_tier_and_keeps_the_chosen_one(): void
    {
        $multi = $this->catalogue(['Silver' => 8000, 'Gold' => 10000, 'Platinum' => 15000])['package'];
        $d = fn (array $x = []) => $this->data([$this->adult('A')], ['tour_package_id' => $multi->id, 'currency' => 'INR'] + $x);
        try {
            app(BookingEngine::class)->create($d(), 'web', $this->customer());
            $this->fail('tier missing');
        } catch (\DomainException $e) {
            $this->assertStringContainsString('Choose a package tier', $e->getMessage());
        }
        $plat = $multi->tiers()->where('name', 'Platinum')->first();
        $b = app(BookingEngine::class)->create($d(['tour_package_tier_id' => $plat->id]), 'web', $this->customer());
        $this->assertSame('Platinum', $b->package_tier);
        $this->assertSame($plat->id, $b->tour_package_tier_id);
        $this->assertSame('15000.00', $b->subtotal);
    }

    public function test_without_a_package_the_old_flat_price_still_works(): void
    {
        $tour = Tour::create(['title' => 'Old', 'slug' => 'old-' . uniqid(), 'base_price' => 1000, 'currency' => 'USD', 'status' => 'published', 'duration_days' => '3 Days']);
        $dep = TourDeparture::create(['tour_id' => $tour->id, 'departs_on' => '2027-02-10', 'capacity' => 5, 'status' => 'open']);
        $b = app(BookingEngine::class)->create(['tour_id' => $tour->id, 'tour_departure_id' => $dep->id, 'travelers' => [['full_name' => 'A'], ['full_name' => 'B']]], 'web', $this->customer());

        $this->assertSame('2000.00', $b->subtotal);
        $this->assertNull($b->tour_package_id);
        $this->assertNull($b->gst_rate);
        $this->assertSame('adult', $b->travelers()->first()->type);
    }

    public function test_the_departure_cutoff_still_applies_to_priced_bookings(): void
    {
        \Illuminate\Support\Carbon::setTestNow('2027-02-07 10:00:00');   // 3 days before: inside the 5-day cut-off
        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('closed');
        app(BookingEngine::class)->create($this->data([$this->adult('A')]), 'web', $this->customer());
    }

    // ------------------------------------------------------------------------ cancellation uses each traveler's own price

    public function test_cancelling_one_of_a_couple_refunds_only_that_travelers_share(): void
    {
        $b = app(BookingEngine::class)->create($this->data([$this->adult('A'), $this->adult('B')], ['currency' => 'INR']), 'web', $this->customer());
        $partner = $b->travelers()->orderBy('id')->skip(1)->first();
        $this->assertSame('10000.00', $partner->price);   // their own adult price
        $this->assertSame(10000.0, $b->priceOf($partner));
    }


    public function test_a_cancelled_traveler_is_refunded_by_the_tier_on_their_own_price(): void
    {
        $this->artisan('cancellation:apply-client-rules', ['--confirm' => true])->assertSuccessful();
        $b = app(BookingEngine::class)->create($this->data([$this->adult('A'), $this->adult('B')], ['currency' => 'INR']), 'web', $this->customer());
        \App\Models\Payment::factory()->create(['booking_id' => $b->id, 'amount' => $b->total_amount, 'currency' => 'INR', 'status' => 'succeeded', 'type' => 'charge']);

        $partner = $b->travelers()->orderBy('id')->skip(1)->value('id');
        $req = app(TravelerCancellationService::class)->open($b->fresh(), [$partner], null, 'One guest cannot travel', 0.0);

        // 63 days before: the 90% tier, on that traveler's own 10,000 (not on half of the booking).
        $this->assertSame(9000.0, (float) $req->calculation['refund']);
    }

    // ------------------------------------------------------------------------ website quote

    private function quoteUrl(array $q = []): string
    {
        return route('pricing.quote', $q + [
            'tour_id' => $this->tour->id, 'departure_id' => $this->dep->id, 'package_id' => $this->pkg->id,
            'adults' => 2, 'currency' => 'USD',
        ]);
    }

    public function test_the_website_quote_returns_the_same_numbers_as_the_booking(): void
    {
        $r = $this->getJson($this->quoteUrl(['children_ages' => [6]]))->assertOk()->assertJsonPath('ok', true);
        $q = $r->json('quote');

        $this->assertSame(340.2, (float) $q['total']);   // 2 adults + a child of 6 (30% off), GST 5%
        $this->assertSame(5.0, (float) $q['breakdown']['gst_rate']);
        $this->assertSame('Winter', $q['breakdown']['season']);
        $this->assertFalse($r->json('show_room_toggle'));   // rooms no longer change the price
        $this->assertSame('family', $q['breakdown']['booking_type']);
        $this->assertStringContainsString('05 Feb 2027', $r->json('availability_note'));   // cut-off: 10 Feb minus 5 days
        $this->assertSame(['Airfare is excluded.'], $r->json('notes'));
        $r->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_the_quote_adds_the_hotel_note_for_children_under_6(): void
    {
        $this->getJson($this->quoteUrl(['children_ages' => [4]]))->assertOk()
            ->assertJsonPath('notes', ['Airfare is excluded.', 'Children under 6 travel free; hotel charges may apply.']);
    }

    public function test_the_quote_takes_the_tier_and_the_booking_type(): void
    {
        $multi = $this->catalogue(['Silver' => 8000, 'Gold' => 10000])['package'];
        $url = fn (array $x = []) => $this->quoteUrl(['package_id' => $multi->id, 'currency' => 'INR'] + $x);
        $this->getJson($url(['adults' => 1]))->assertStatus(422)->assertJsonPath('error', fn ($m) => str_contains($m, 'Choose a package tier'));
        $silver = $multi->tiers()->where('name', 'Silver')->first();
        $r = $this->getJson($url(['adults' => 2, 'tier_id' => $silver->id, 'booking_type' => 'couple']))->assertOk();
        $this->assertSame(16800.0, (float) $r->json('quote.total'));   // 2 x 8,000 + 5% GST
        $this->getJson($url(['adults' => 3, 'tier_id' => $silver->id, 'booking_type' => 'couple']))->assertStatus(422);
        $other = $this->catalogue(['Silver' => 1])['tiers']['Silver'];
        $this->getJson($url(['adults' => 1, 'tier_id' => $other->id]))->assertStatus(422);   // a tier of another package is not accepted
    }

    public function test_the_website_quote_explains_every_refusal(): void
    {
        $this->getJson($this->quoteUrl(['children_ages' => [18]]))->assertStatus(422)->assertJsonPath('ok', false)->assertJsonPath('error', fn ($m) => str_contains($m, 'added as an adult'));
        $this->getJson($this->quoteUrl(['package_id' => 99999]))->assertStatus(422);
        $this->getJson($this->quoteUrl(['adults' => 0]))->assertStatus(422);
        $this->getJson($this->quoteUrl(['currency' => 'JPY']))->assertStatus(422)->assertJsonPath('ok', false);
        $this->getJson($this->quoteUrl(['adults' => 2, 'booking_type' => 'single']))->assertStatus(422);
    }

    public function test_the_currency_list_has_inr_as_the_default(): void
    {
        $r = $this->getJson(route('pricing.currencies'))->assertOk();
        $this->assertSame('INR', $r->json('default'));
        $this->assertSame('Airfare is excluded.', $r->json('airfare_note'));
        $codes = array_column($r->json('currencies'), 'code');
        $this->assertContains('INR', $codes);
        $this->assertContains('USD', $codes);
    }

    // ------------------------------------------------------------------------ Razorpay only

    public function test_the_razorpay_command_routes_every_currency_to_razorpay(): void
    {
        $this->assertSame('stripe', PaymentSetting::routedProvider('USD'));   // the shipped default
        $this->artisan('payments:razorpay-only')->assertSuccessful();
        $this->assertSame('razorpay', PaymentSetting::routedProvider('USD'));
        $this->assertSame('razorpay', PaymentSetting::routedProvider('EUR'));
        $this->assertSame('razorpay', PaymentSetting::routedProvider('INR'));

        PaymentSetting::putField('razorpay', 'enabled', '1');
        PaymentSetting::putField('razorpay', 'secret_key', 'rzp_secret_x');
        $this->assertSame('razorpay', Gateway::providerFor('USD'));
    }

    public function test_the_staff_form_has_no_insurance_box_unless_insurance_is_on(): void
    {
        $staff = $this->userWith(['admin.assisted.create'], 'csr-ins@example.test', 'CSR');
        $this->actingAs($staff)->get(route('admin.assisted.create'))->assertOk()->assertDontSee('Add travel insurance');
        config(['booking.insurance_enabled' => true]);
        $this->actingAs($staff)->get(route('admin.assisted.create'))->assertOk()->assertSee('Add travel insurance');
    }
}

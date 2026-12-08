<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingTraveler;
use App\Models\CancellationRequest;
use App\Models\Payment;
use App\Models\PaymentSetting;
use App\Models\Tour;
use App\Models\TourDeparture;
use App\Models\User;
use App\Services\Cancellations\CancellationDecisionService;
use App\Services\Cancellations\CancellationPolicy;
use App\Services\Cancellations\CancellationRequestService;
use App\Services\Cancellations\TravelerCancellationService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\SignsInAsStaff;
use Tests\TestCase;

/**
 * Client rules of the Requirements Specification: refund tiers are measured to the exact start time of the tour
 * (more than 30 days 90%, 15-30 days 75%, 3-14 days 50%, 48-72 hours 25%, under 48 hours 0%),
 * no travel credit, and a guest left alone in a shared room flags the booking for a single-room price adjustment.
 */
class CancellationHoursAndFlagTest extends TestCase
{
    use RefreshDatabase, SignsInAsStaff;

    private const START = '2027-03-10 09:00:00';   // tour start: departure date + booking.tour_start_time

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('cancellation:apply-client-rules', ['--confirm' => true])->assertSuccessful();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function booking(int $n = 2, float $each = 1000): Booking
    {
        $tour = Tour::create(['title' => 'Kerala Wellness', 'slug' => 'k-' . uniqid(), 'base_price' => $each, 'currency' => 'USD', 'status' => 'published', 'duration_days' => '5 Days']);
        $dep = TourDeparture::create(['tour_id' => $tour->id, 'departs_on' => '2027-03-10', 'capacity' => null, 'status' => 'open']);
        $b = Booking::factory()->create([
            'user_id' => User::factory()->create()->id, 'tour_id' => $tour->id, 'tour_departure_id' => $dep->id, 'status' => 'confirmed',
            'travelers_count' => $n, 'subtotal' => $each * $n, 'insurance_amount' => 0, 'total_amount' => $each * $n, 'currency' => 'USD', 'payment_status' => 'paid',
        ]);
        for ($i = 0; $i < $n; $i++) {
            BookingTraveler::factory()->create(['booking_id' => $b->id, 'is_lead' => $i === 0, 'full_name' => 'Traveler ' . ($i + 1), 'price' => $each]);
        }
        Payment::factory()->create(['booking_id' => $b->id, 'amount' => $each * $n, 'currency' => 'USD', 'status' => 'succeeded', 'type' => 'charge']);

        return $b->fresh();
    }

    private function percentWhen(string $before): int
    {
        $start = CarbonImmutable::parse(self::START);
        $at = $start->modify($before);   // e.g. '-31 days', '+1 hour'
        Carbon::setTestNow($at);

        return app(CancellationRequestService::class)->open($this->booking(), null, 'Testing the refund tiers', 'staff', $at)->calculation['percent'];
    }

    public static function moments(): array
    {
        return [
            '31 days' => ['-31 days', 90],
            '30 days and 5 minutes (still more than 30 days)' => ['-30 days -5 minutes', 90],
            'exactly 30 days' => ['-30 days', 75],
            '15 days' => ['-15 days', 75],
            '14 days 23 hours' => ['-14 days -23 hours', 50],
            '4 days' => ['-4 days', 50],
            'exactly 72 hours' => ['-72 hours', 50],
            '71 hours' => ['-71 hours', 25],
            'exactly 48 hours' => ['-48 hours', 25],
            '47 hours 59 minutes' => ['-47 hours -59 minutes', 0],
            '2 hours' => ['-2 hours', 0],
            'after the tour started' => ['+1 hour', 0],
        ];
    }

    /** @dataProvider moments */
    public function test_the_refund_percent_follows_the_exact_time_before_the_tour_starts(string $before, int $percent): void
    {
        $this->assertSame($percent, $this->percentWhen($before));
    }

    public function test_a_cancellation_after_the_start_time_gets_nothing(): void
    {
        $at = CarbonImmutable::parse(self::START)->addHour();
        Carbon::setTestNow($at);
        $r = app(CancellationRequestService::class)->open($this->booking(), null, 'Testing the refund tiers', 'staff', $at);
        $this->assertSame(0, $r->calculation['percent']);
        $this->assertSame(0.0, (float) $r->calculated_refund);
    }

    public function test_the_exact_request_time_is_saved(): void
    {
        $at = CarbonImmutable::parse('2027-02-01 17:45:00');
        Carbon::setTestNow($at);
        $r = app(CancellationRequestService::class)->open($this->booking(), null, 'Testing the saved time', 'staff', $at);
        $this->assertSame('2027-02-01 17:45:00', $r->fresh()->requested_at->format('Y-m-d H:i:s'));
    }

    public function test_the_tour_start_time_can_be_changed_in_config(): void
    {
        config(['booking.tour_start_time' => '18:00']);
        $at = CarbonImmutable::parse('2027-03-08 17:00:00');   // 49 hours before 18:00 on the 10th
        Carbon::setTestNow($at);
        $r = app(CancellationRequestService::class)->open($this->booking(), null, 'Testing the start time', 'staff', $at);
        $this->assertSame(25, $r->calculation['percent']);
    }

    public function test_the_client_tiers_are_saved_and_described(): void
    {
        $p = CancellationPolicy::current();
        $this->assertSame([90, 75, 50, 25, 0], array_column($p->tiers, 'percent'));
        $this->assertSame([30.001, 15, 3, 2, 0], array_map(fn ($t) => $t['min_days'] + 0, $p->tiers));
        $this->assertStringContainsString('More than 30 days', $p->describeTiers()[0]);
        $this->assertStringContainsString('48 hours', implode(' ', $p->describeTiers()));
    }

    public function test_the_rules_page_accepts_hours_as_decimals(): void
    {
        $this->signInAsSuperAdmin();
        $this->put(route('admin.settings.cancellation.update'), [
            'tiers' => [['min_days' => '30.001', 'percent' => 90], ['min_days' => '2', 'percent' => 25], ['min_days' => '0', 'percent' => 0]],
            'base' => 'tour_price', 'fixed_fee' => 0, 'credit_percent' => 100, 'credit_months' => 12, 'refund_days_min' => 7, 'refund_days_max' => 10, 'confirmed' => 1,
        ])->assertSessionHasNoErrors();
        $this->assertSame([30.001, 2, 0], array_map(fn ($t) => $t['min_days'] + 0, CancellationPolicy::current()->tiers));
        $this->get(route('admin.settings.cancellation'))->assertOk()->assertSee('step="0.001"', false);
    }

    // ---------------------------------------------------------------- no travel credit

    public function test_travel_credit_is_gone_from_the_admin(): void
    {
        $this->assertFalse(Route::has('admin.cancellations.credit'));
        $this->signInAsSuperAdmin();
        $r = CancellationRequest::factory()->create(['booking_id' => $this->booking()->id, 'status' => 'approved']);
        $this->get(route('admin.cancellations.show', $r))->assertOk()->assertDontSee('Travel credit')->assertDontSee('Issue credit');
    }

    // ---------------------------------------------------------------- single-room flag

    private function cancelOneOfTwo(bool $flag): array
    {
        Carbon::setTestNow('2027-01-01 09:00:00');
        $b = $this->booking(2);
        $ids = $b->travelers()->orderBy('id')->pluck('id')->all();
        $req = app(TravelerCancellationService::class)->open($b, [$ids[1]], null, 'One guest cannot travel', 0.0, 'staff', null, $flag);

        return [$b, $req];
    }

    public function test_approving_with_the_flag_marks_the_booking_for_a_single_room_adjustment(): void
    {
        [$b, $req] = $this->cancelOneOfTwo(true);
        $this->assertFalse($b->fresh()->single_room_adjustment, 'nothing is flagged before approval');

        app(CancellationDecisionService::class)->approve($req, User::factory()->create());

        $b = $b->fresh();
        $this->assertTrue($b->single_room_adjustment);
        $this->assertNotNull($b->single_room_flagged_at);
        $this->assertStringContainsString($req->reference, $b->single_room_note);
        $this->assertSame(1, $b->travelers_count);
    }

    public function test_without_the_flag_nothing_is_flagged(): void
    {
        [$b, $req] = $this->cancelOneOfTwo(false);
        app(CancellationDecisionService::class)->approve($req, User::factory()->create());
        $this->assertFalse($b->fresh()->single_room_adjustment);
    }

    public function test_rejecting_the_request_flags_nothing(): void
    {
        [$b, $req] = $this->cancelOneOfTwo(true);
        app(CancellationDecisionService::class)->reject($req, User::factory()->create(), 'Not accepted this time.');
        $this->assertFalse($b->fresh()->single_room_adjustment);
        $this->assertSame(2, $b->fresh()->travelers_count);
    }

    public function test_the_form_ticks_the_flag_and_the_booking_page_shows_the_alert_and_settles_it(): void
    {
        $this->signInAsSuperAdmin();
        Carbon::setTestNow('2027-01-01 09:00:00');
        $b = $this->booking(2);
        $second = $b->travelers()->orderBy('id')->skip(1)->value('id');

        $this->get(route('admin.bookings.show', $b))->assertOk()->assertSee('name="single_room_flag"', false);

        $this->post(route('admin.bookings.cancel', $b), ['scope' => 'travelers', 'reason' => 'One guest cannot travel', 'traveler_ids' => [$second], 'single_room_flag' => 1])->assertRedirect();
        $req = CancellationRequest::firstOrFail();
        $this->assertTrue((bool) $req->single_room_flag);

        app(CancellationDecisionService::class)->approve($req, User::factory()->create());
        $this->get(route('admin.bookings.show', $b))->assertOk()->assertSee('Single-room price adjustment needed');

        $this->post(route('admin.bookings.single_room_settled', $b))->assertRedirect();
        $b = $b->fresh();
        $this->assertFalse($b->single_room_adjustment);
        $this->assertNotNull($b->single_room_settled_at);
        $this->get(route('admin.bookings.show', $b))->assertDontSee('Single-room price adjustment needed');
    }

    public function test_settling_needs_the_cancel_permission(): void
    {
        $b = $this->booking(2);
        $b->update(['single_room_adjustment' => true]);
        $this->actingAs($this->userWith(['admin.bookings.view'], 'v@example.test', 'Viewer'));
        $this->post(route('admin.bookings.single_room_settled', $b))->assertForbidden();
        $this->assertTrue($b->fresh()->single_room_adjustment);
    }
}

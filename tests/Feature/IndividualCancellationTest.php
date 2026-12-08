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
use App\Services\Bookings\BookingEngine;
use App\Services\Cancellations\CancellationCompletionService;
use App\Services\Cancellations\CancellationDecisionService;
use App\Services\Cancellations\CancellationRequestService;
use App\Services\Cancellations\TravelerCancellationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SignsInAsStaff;
use Tests\TestCase;

/** Staff cancel a whole booking, or only some travelers while the rest continue. Client tiers: 31+ 90%, 15-30 75%, 3-14 50%, 2 25%, else 0. */
class IndividualCancellationTest extends TestCase
{
    use RefreshDatabase, SignsInAsStaff;

    protected function setUp(): void
    {
        parent::setUp();
        \Illuminate\Support\Carbon::setTestNow('2026-12-03 09:00:00');   // same clock time as the tour start, so N days is exactly N x 24 hours
        PaymentSetting::put('cancel.tiers', json_encode([
            ['min_days' => 31, 'percent' => 90], ['min_days' => 15, 'percent' => 75], ['min_days' => 3, 'percent' => 50],
            ['min_days' => 2, 'percent' => 25], ['min_days' => 0, 'percent' => 0],
        ]));
    }

    protected function tearDown(): void
    {
        \Illuminate\Support\Carbon::setTestNow();
        parent::tearDown();
    }

    /** 5 travelers at 1,000 each, paid in full, departing in $days days. */
    private function booking(int $days = 40, int $n = 5, float $each = 1000, float $insurance = 0, float $paid = null): Booking
    {
        $tour = Tour::create(['title' => 'Kerala Wellness', 'slug' => 'k-' . uniqid(), 'base_price' => $each, 'currency' => 'USD', 'status' => 'published', 'duration_days' => '5 Days']);
        $dep = TourDeparture::create(['tour_id' => $tour->id, 'departs_on' => now()->addDays($days)->toDateString(), 'capacity' => 10, 'status' => 'open']);
        $total = $each * $n + $insurance;
        $b = Booking::factory()->create([
            'user_id' => User::factory()->create()->id, 'tour_id' => $tour->id, 'tour_departure_id' => $dep->id, 'status' => 'confirmed',
            'travelers_count' => $n, 'subtotal' => $each * $n, 'insurance_amount' => $insurance, 'total_amount' => $total, 'currency' => 'USD', 'payment_status' => 'paid',
        ]);
        for ($i = 0; $i < $n; $i++) {
            BookingTraveler::factory()->create(['booking_id' => $b->id, 'is_lead' => $i === 0, 'full_name' => 'Traveler ' . ($i + 1), 'price' => $each]);
        }
        Payment::factory()->create(['booking_id' => $b->id, 'amount' => $paid ?? $total, 'currency' => 'USD', 'status' => 'succeeded', 'type' => 'charge']);

        return $b->fresh();
    }

    private function ids(Booking $b, array $positions): array
    {
        $all = $b->travelers()->orderBy('id')->pluck('id')->all();

        return array_map(fn ($p) => $all[$p - 1], $positions);
    }

    private function svc(): TravelerCancellationService
    {
        return app(TravelerCancellationService::class);
    }

    private function approve(CancellationRequest $r): CancellationRequest
    {
        return app(CancellationDecisionService::class)->approve($r, User::factory()->create(), null, true);
    }

    public function test_one_of_five_cancels_at_90_percent_and_the_booking_is_untouched_until_approval(): void
    {
        $b = $this->booking(40);
        $r = $this->svc()->open($b, $this->ids($b, [5]), null, 'Medical reason for one traveler');

        $this->assertSame('travelers', $r->scope);
        $this->assertSame('pending', $r->status);
        $this->assertSame(900.0, (float) $r->calculated_refund);
        $this->assertSame(1000.0, (float) data_get($r->calculation, 'partial.package_share'));
        $this->assertSame(900.0, (float) data_get($r->calculation, 'partial.entitlement_package'));
        $this->assertSame(90, (int) $r->calculation['percent']);

        $b->refresh();
        $this->assertSame('confirmed', $b->status, 'the others are still travelling');
        $this->assertSame(5, $b->travelers_count);
        $this->assertSame(0, $b->travelers()->where('status', 'cancelled')->count());
        $this->assertSame(1, $r->travelers()->count());
        $this->assertSame(1000.0, (float) $r->travelers->first()->pivot->price);
    }

    /** @dataProvider tiers */
    public function test_refund_follows_the_client_tiers(int $days, float $expected): void
    {
        $b = $this->booking($days);
        $r = $this->svc()->open($b, $this->ids($b, [2]), null, 'Reason for one traveler');
        $this->assertSame($expected, (float) $r->calculated_refund);
    }

    public static function tiers(): array
    {
        return [[45, 900.0], [31, 900.0], [30, 750.0], [15, 750.0], [14, 500.0], [3, 500.0], [2, 250.0], [1, 0.0], [0, 0.0]];
    }

    public function test_refund_uses_each_travelers_own_price(): void
    {
        $b = $this->booking(40, 2, 1000);
        // lead pays 1,000 and the second traveler 500 (twin sharing)
        $second = $b->travelers()->orderBy('id')->skip(1)->first();
        $second->update(['price' => 500]);
        $b->update(['subtotal' => 1500, 'total_amount' => 1500]);
        Payment::query()->where('booking_id', $b->id)->update(['amount' => 1500]);

        $r = $this->svc()->open($b->fresh(), [$second->id], null, 'Second traveler cancels');
        $this->assertSame(450.0, (float) $r->calculated_refund);
    }

    public function test_two_travelers_together_add_up(): void
    {
        $b = $this->booking(40);
        $r = $this->svc()->open($b, $this->ids($b, [4, 5]), null, 'Two travelers cancel');
        $this->assertSame(1800.0, (float) $r->calculated_refund);
        $this->assertSame(2, $r->travelers()->count());
    }

    public function test_a_part_paid_booking_refunds_only_what_is_paid_beyond_what_is_still_owed(): void
    {
        $b = $this->booking(40, 5, 1000, 0, 1000); // 5,000 total, only 1,000 paid
        $r = $this->svc()->open($b, $this->ids($b, [5]), null, 'Deposit only so far');
        $this->assertSame(0.0, (float) $r->calculated_refund, 'owed after = 5,000 - 900 = 4,100, which is more than the 1,000 paid');
        $this->assertSame(900.0, (float) data_get($r->calculation, 'partial.entitlement_package'));

        $b2 = $this->booking(40, 5, 1000, 0, 4500);   // 4,500 paid of 5,000
        $r2 = $this->svc()->open($b2, $this->ids($b2, [5]), null, 'Mostly paid');
        $this->assertSame(400.0, (float) $r2->calculated_refund, '4,500 - (5,000 - 900)');
    }

    public function test_single_room_charge_is_taken_from_the_refund(): void
    {
        $b = $this->booking(40);
        $r = $this->svc()->open($b, $this->ids($b, [5]), null, 'Twin partner left', 300.0);

        $this->assertSame(600.0, (float) $r->calculated_refund, '900 entitlement - 300 charge');
        $this->assertSame(300.0, (float) $r->single_supplement);
        $this->approve($r);
        $this->assertSame(4400.0, (float) $b->fresh()->total_amount, '5,000 - 900 + 300');
    }

    public function test_insurance_is_not_refunded_by_default_and_stays_on_the_booking(): void
    {
        $b = $this->booking(40, 5, 1000, 250);
        $r = $this->svc()->open($b, $this->ids($b, [5]), null, 'Insurance stays');
        $this->assertSame(900.0, (float) $r->calculated_refund);
        $this->assertSame(0.0, (float) data_get($r->calculation, 'partial.insurance_share'));

        $this->approve($r);
        $b->refresh();
        $this->assertSame(250.0, (float) $b->insurance_amount);
        $this->assertSame(4350.0, (float) $b->total_amount, '5,250 - 900');
    }

    public function test_refundable_insurance_is_shared_per_traveler(): void
    {
        PaymentSetting::put('cancel.insurance_refundable', '1');
        $b = $this->booking(40, 5, 1000, 250);
        $r = $this->svc()->open($b, $this->ids($b, [5]), null, 'Insurance refundable');

        $this->assertSame(50.0, (float) data_get($r->calculation, 'partial.insurance_share'), '250 / 5 travelers');
        $this->assertSame(45.0, (float) data_get($r->calculation, 'partial.entitlement_insurance'));
        $this->assertSame(945.0, (float) $r->calculated_refund);
        $this->approve($r);
        $this->assertSame(205.0, (float) $b->fresh()->insurance_amount, '250 - 45');
    }

    public function test_approval_cancels_the_travelers_frees_the_seat_and_lowers_the_booking(): void
    {
        $b = $this->booking(40);
        $engine = app(BookingEngine::class);
        $dep = $b->departure;
        $before = $engine->seatsLeft($dep);

        $r = $this->approve($this->svc()->open($b, $this->ids($b, [5]), null, 'Seat should come back'));
        $b->refresh();

        $this->assertSame('approved', $r->status);
        $this->assertSame('confirmed', $b->status);
        $this->assertSame(4, $b->travelers_count);
        $this->assertSame($before + 1, $engine->seatsLeft($dep->fresh()));
        $this->assertSame(4100.0, (float) $b->total_amount);
        $this->assertSame(4100.0, (float) $b->subtotal);

        $gone = BookingTraveler::find($this->ids($b, [5])[0]);
        $this->assertSame('cancelled', $gone->status);
        $this->assertNotNull($gone->cancelled_at);
        $this->assertSame($r->id, (int) $gone->cancellation_request_id);
        $this->assertSame(4, $b->activeTravelers()->count());
    }

    public function test_when_the_lead_cancels_the_next_traveler_becomes_lead(): void
    {
        $b = $this->booking(40);
        $leadId = $this->ids($b, [1])[0];
        $this->approve($this->svc()->open($b, [$leadId], null, 'The lead cannot travel'));

        $this->assertFalse((bool) BookingTraveler::find($leadId)->is_lead);
        $leads = $b->travelers()->where('status', 'active')->where('is_lead', true)->get();
        $this->assertCount(1, $leads);
        $this->assertSame($this->ids($b, [2])[0], $leads->first()->id);
    }

    public function test_rejecting_changes_nothing(): void
    {
        $b = $this->booking(40);
        $r = $this->svc()->open($b, $this->ids($b, [5]), null, 'Will be rejected');
        app(CancellationDecisionService::class)->reject($r, User::factory()->create(), 'The customer changed their mind.');

        $b->refresh();
        $this->assertSame('confirmed', $b->status);
        $this->assertSame(5, $b->travelers_count);
        $this->assertSame(5000.0, (float) $b->total_amount);
        $this->assertSame(0, $b->travelers()->where('status', 'cancelled')->count());
    }

    public function test_marking_the_refund_paid_keeps_the_booking_going_and_balances_the_payments(): void
    {
        $b = $this->booking(40);
        $r = $this->approve($this->svc()->open($b, $this->ids($b, [5]), null, 'Refund then continue'));
        app(CancellationCompletionService::class)->markRefunded($r, User::factory()->create(), ['method' => 'bank_transfer']);

        $b->refresh();
        $this->assertSame('refunded', $r->fresh()->status);
        $this->assertSame('confirmed', $b->status, 'not cancelled: four travelers continue');
        $this->assertSame(900.0, (float) Payment::where('booking_id', $b->id)->where('type', 'refund')->sum('amount'));
        $this->assertSame(4100.0, $b->paidAmount());
        $this->assertSame('paid', $b->payment_status);
    }

    public function test_a_second_individual_cancellation_works_after_the_first(): void
    {
        $b = $this->booking(40);
        $first = $this->approve($this->svc()->open($b, $this->ids($b, [5]), null, 'First one leaves'));
        app(CancellationCompletionService::class)->markRefunded($first, User::factory()->create(), ['method' => 'cash']);

        $second = $this->svc()->open($b->fresh(), $this->ids($b, [4]), null, 'Second one leaves');
        $this->assertSame(900.0, (float) $second->calculated_refund);
        $this->approve($second);
        app(CancellationCompletionService::class)->markRefunded($second, User::factory()->create(), ['method' => 'cash']);

        $b->refresh();
        $this->assertSame(3, $b->travelers_count);
        $this->assertSame(3200.0, (float) $b->total_amount);
        $this->assertSame(3200.0, $b->paidAmount());
        $this->assertSame('paid', $b->payment_status);
    }

    public function test_travel_credit_is_refused_for_an_individual_cancellation(): void
    {
        $b = $this->booking(40);
        $r = $this->approve($this->svc()->open($b, $this->ids($b, [5]), null, 'No credit here'));

        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('not available for an individual cancellation');
        app(CancellationCompletionService::class)->issueCredit($r, User::factory()->create());
    }

    public function test_the_service_refuses_bad_requests(): void
    {
        $b = $this->booking(40);
        $other = $this->booking(40, 2);
        $cases = [
            'nobody chosen' => [$b, [], 'Choose at least one traveler'],
            'a traveler of another booking' => [$b, $other->travelers()->pluck('id')->take(1)->all(), 'not on this booking'],
            'everyone' => [$b, $b->travelers()->pluck('id')->all(), 'Cancel whole booking'],
        ];
        foreach ($cases as $name => [$booking, $ids, $message]) {
            try {
                $this->svc()->open($booking, $ids, null, 'x');
                $this->fail("expected a refusal: $name");
            } catch (\DomainException $e) {
                $this->assertStringContainsString($message, $e->getMessage(), $name);
            }
        }
        $this->assertSame(0, CancellationRequest::count());

        $this->expectException(\DomainException::class);
        $this->svc()->open($b, $this->ids($b, [1]), null, 'x', -5.0);
    }

    public function test_one_open_request_per_booking_and_no_double_cancellation(): void
    {
        $b = $this->booking(40);
        $r = $this->svc()->open($b, $this->ids($b, [5]), null, 'First request here');
        try {
            $this->svc()->open($b, $this->ids($b, [4]), null, 'Second request');
            $this->fail('expected a refusal');
        } catch (\DomainException $e) {
            $this->assertStringContainsString('already has an open cancellation request', $e->getMessage());
        }

        $this->approve($r);
        app(CancellationCompletionService::class)->markRefunded($r, User::factory()->create(), ['method' => 'cash']);
        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('not on this booking or was already cancelled');
        $this->svc()->open($b->fresh(), $this->ids($b, [5]), null, 'Same traveler again');
    }

    public function test_price_falls_back_to_an_equal_share_for_old_rows(): void
    {
        $b = $this->booking(40, 4, 1000);
        $t = $b->travelers()->first();
        $t->update(['price' => null]);
        $this->assertSame(1000.0, $b->fresh()->priceOf($t->fresh()));
    }

    // ---------- the booking page ----------

    public function test_staff_can_cancel_the_whole_booking_from_the_booking_page(): void
    {
        $this->signInAsSuperAdmin();
        $b = $this->booking(40);

        $this->post(route('admin.bookings.cancel', $b), ['scope' => 'booking', 'reason' => 'Customer called to cancel'])
            ->assertRedirect();

        $r = CancellationRequest::firstOrFail();
        $this->assertSame('booking', $r->scope);
        $this->assertSame('staff', $r->source);
        $this->assertSame('cancellation_requested', $b->fresh()->status);
        $this->assertSame(4500.0, (float) $r->calculated_refund);
    }

    public function test_staff_can_cancel_selected_travelers_from_the_booking_page(): void
    {
        $user = $this->signInAsSuperAdmin();
        $b = $this->booking(40);

        $this->post(route('admin.bookings.cancel', $b), ['scope' => 'travelers', 'traveler_ids' => $this->ids($b, [5]), 'reason' => 'One traveler is unwell', 'single_supplement' => 0])
            ->assertRedirect();

        $r = CancellationRequest::firstOrFail();
        $this->assertTrue($r->isPartial());
        $this->assertSame($user->id, $r->requested_by);
        $this->assertSame('confirmed', $b->fresh()->status);
        $this->assertSame(900.0, (float) $r->calculated_refund);
    }

    public function test_the_form_needs_a_reason_and_travelers(): void
    {
        $this->signInAsSuperAdmin();
        $b = $this->booking(40);

        $this->post(route('admin.bookings.cancel', $b), ['scope' => 'booking', 'reason' => 'short'])->assertSessionHasErrors('reason');
        $this->post(route('admin.bookings.cancel', $b), ['scope' => 'travelers', 'reason' => 'A proper reason here'])->assertSessionHasErrors('traveler_ids');
        $this->post(route('admin.bookings.cancel', $b), ['scope' => 'travelers', 'traveler_ids' => $b->travelers()->pluck('id')->all(), 'reason' => 'Everyone ticked'])
            ->assertSessionHasErrors('cancel');
        $this->assertSame(0, CancellationRequest::count());
    }

    public function test_a_cancelled_booking_cannot_be_cancelled_again_from_the_page(): void
    {
        $this->signInAsSuperAdmin();
        $b = $this->booking(40);
        $b->update(['status' => 'cancelled']);

        $this->post(route('admin.bookings.cancel', $b), ['scope' => 'booking', 'reason' => 'Trying again later'])->assertSessionHasErrors('cancel');
        $this->assertSame(0, CancellationRequest::count());
    }

    public function test_only_staff_with_the_create_permission_can_start_a_cancellation(): void
    {
        $b = $this->booking(40);

        $this->actingAs($this->userWith(['admin.bookings.view'], 'v@example.test', 'Viewer'));
        $this->post(route('admin.bookings.cancel', $b), ['scope' => 'booking', 'reason' => 'Not allowed to do this'])->assertForbidden();
        $this->get(route('admin.bookings.show', $b))->assertOk()->assertDontSee('Cancel and refund');

        $this->actingAs($this->userWith(['admin.bookings.view', 'admin.cancellations.create'], 'c@example.test', 'Canceller'));
        $this->get(route('admin.bookings.show', $b))->assertOk()->assertSee('Cancel and refund')->assertSee('Traveler 3');
        $this->post(route('admin.bookings.cancel', $b), ['scope' => 'booking', 'reason' => 'Allowed to do this'])->assertRedirect();
        $this->assertSame(1, CancellationRequest::count());
    }

    public function test_the_booking_page_marks_cancelled_travelers(): void
    {
        $this->signInAsSuperAdmin();
        $b = $this->booking(40);
        $this->approve($this->svc()->open($b, $this->ids($b, [5]), null, 'Shown as cancelled'));

        $this->get(route('admin.bookings.show', $b))->assertOk()->assertSee('Cancelled ' . now()->format('d M Y'));
    }

    public function test_the_page_points_to_an_open_request_instead_of_the_form(): void
    {
        $this->signInAsSuperAdmin();
        $b = $this->booking(40);
        $r = $this->svc()->open($b, $this->ids($b, [5]), null, 'Waiting for a decision');

        $this->get(route('admin.bookings.show', $b))->assertOk()->assertSee($r->reference)->assertDontSee('Open cancellation request');
    }

    public function test_the_request_page_shows_the_travelers_and_the_rule_used(): void
    {
        $this->signInAsSuperAdmin();
        $b = $this->booking(40);
        $r = $this->svc()->open($b, $this->ids($b, [5]), null, 'Review this one');

        $this->get(route('admin.cancellations.show', $r))->assertOk()->assertSee('Individual cancellation')->assertSee('Traveler 5');
    }
}

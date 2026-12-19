<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingService;
use App\Models\BookingStatusLog;
use App\Models\BookingTraveler;
use App\Models\Payment;
use App\Models\Tour;
use App\Models\TourDeparture;
use App\Models\User;
use App\Notifications\BookingStatusNotification;
use App\Services\Bookings\BookingStatusService;
use App\Services\Cancellations\CancellationDecisionService;
use App\Services\Cancellations\CancellationRequestService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\SignsInAsStaff;
use Tests\TestCase;

/** Client statuses: request received, availability pending, supplier pending, payment pending, confirmed, partially confirmed, rejected, cancelled, refund processing, completed. */
class BookingStatusTest extends TestCase
{
    use RefreshDatabase, SignsInAsStaff;

    private function booking(array $o = []): Booking
    {
        $tour = Tour::create(['title' => 'Kerala Wellness', 'slug' => 'k-' . uniqid(), 'base_price' => 1000, 'currency' => 'USD', 'status' => 'published', 'duration_days' => '5 Days']);
        $dep = TourDeparture::create(['tour_id' => $tour->id, 'departs_on' => now()->addDays(60)->toDateString(), 'capacity' => 10, 'status' => 'open']);
        $b = Booking::factory()->create($o + [
            'user_id' => User::factory()->create(['email' => 'cust+' . uniqid() . '@example.test'])->id, 'tour_id' => $tour->id, 'tour_departure_id' => $dep->id,
            'status' => 'pending', 'payment_status' => 'unpaid', 'travelers_count' => 2, 'subtotal' => 1000, 'insurance_amount' => 0, 'total_amount' => 1000, 'currency' => 'USD',
        ]);
        BookingTraveler::factory()->create(['booking_id' => $b->id, 'is_lead' => true, 'email' => 'lead@example.test']);

        return $b->fresh();
    }

    private function svc(Booking $b, string $type = 'hotel', string $status = 'pending'): BookingService
    {
        return $b->services()->create(['type' => $type, 'name' => ucfirst($type) . ' stay', 'status' => $status]);
    }

    private function pay(Booking $b, float $amount): void
    {
        Payment::factory()->create(['booking_id' => $b->id, 'amount' => $amount, 'currency' => 'USD', 'status' => 'succeeded', 'type' => 'charge']);
        $b->fresh()->syncPaymentStatus();
    }

    // ----------------------------------------------------------------------------- the list of statuses

    public function test_every_client_status_exists_with_a_label(): void
    {
        foreach (['pending', 'availability_pending', 'supplier_pending', 'payment_pending', 'confirmed', 'partially_confirmed', 'rejected', 'cancelled', 'refund_processing', 'completed'] as $s) {
            $this->assertContains($s, Booking::STATUSES);
            $this->assertArrayHasKey($s, Booking::STATUS_LABELS);
        }
        $this->assertSame('Booking request received', Booking::STATUS_LABELS['pending']);
        $this->assertSame('Rejected / unavailable', Booking::STATUS_LABELS['rejected']);
    }

    // ----------------------------------------------------------------------------- following the arrangements

    public function test_added_arrangements_start_the_supplier_confirmation_step(): void
    {
        Notification::fake();
        $this->signInAsSuperAdmin();
        $b = $this->booking();
        $this->post(route('admin.bookings.services.store', $b), ['type' => 'hotel', 'name' => 'Munnar resort, 3 nights'])->assertRedirect();
        $this->assertSame('supplier_pending', $b->fresh()->status);
    }

    public function test_one_confirmed_of_two_is_partially_confirmed(): void
    {
        Notification::fake();
        $b = $this->booking();
        $hotel = $this->svc($b, 'hotel');
        $this->svc($b, 'taxi');
        $hotel->update(['status' => 'confirmed', 'confirmation_ref' => 'H-1']);
        app(BookingStatusService::class)->recalculate($b->fresh());
        $this->assertSame('partially_confirmed', $b->fresh()->status);
    }

    public function test_all_confirmed_but_unpaid_waits_for_payment_then_the_payment_confirms_it(): void
    {
        Notification::fake();
        $b = $this->booking();
        $this->svc($b, 'hotel', 'confirmed');
        $this->svc($b, 'taxi', 'confirmed');
        app(BookingStatusService::class)->recalculate($b->fresh());
        $this->assertSame('payment_pending', $b->fresh()->status);

        $this->pay($b, 1000);   // the payment arrives: Booking::syncPaymentStatus() re-checks the status
        $this->assertSame('confirmed', $b->fresh()->status);
    }

    public function test_a_partial_payment_is_not_enough_to_confirm(): void
    {
        Notification::fake();
        $b = $this->booking();
        $this->svc($b, 'hotel', 'confirmed');
        $this->pay($b, 400);
        app(BookingStatusService::class)->recalculate($b->fresh());
        $this->assertSame('payment_pending', $b->fresh()->status);
    }

    public function test_all_unavailable_and_unpaid_is_rejected_and_frees_the_seats(): void
    {
        Notification::fake();
        $b = $this->booking();
        $this->svc($b, 'hotel', 'unavailable');
        app(BookingStatusService::class)->recalculate($b->fresh());
        $this->assertSame('rejected', $b->fresh()->status);

        $left = app(\App\Services\Bookings\BookingEngine::class)->quote(Tour::find($b->tour_id), TourDeparture::find($b->tour_departure_id), 1, false)->seatsLeft;
        // the 2 seats of the rejected booking are free again (capacity 10, none held)
        $this->assertSame(10, $left);
    }

    public function test_a_paid_booking_is_never_rejected_automatically(): void
    {
        Notification::fake();
        $b = $this->booking();
        $this->pay($b, 1000);
        $b = $b->fresh();
        $this->svc($b, 'hotel', 'unavailable');
        app(BookingStatusService::class)->recalculate($b->fresh());
        $this->assertSame('partially_confirmed', $b->fresh()->status);   // staff decide, through Cancellations, so the refund is tracked
    }

    public function test_a_booking_without_arrangements_keeps_its_status(): void
    {
        $b = $this->booking(['status' => 'confirmed']);
        $this->assertFalse(app(BookingStatusService::class)->recalculate($b));
        $this->assertSame('confirmed', $b->fresh()->status);
    }

    public function test_removing_the_last_waiting_arrangement_moves_the_status_on(): void
    {
        Notification::fake();
        $this->signInAsSuperAdmin();
        $b = $this->booking();
        $this->svc($b, 'hotel', 'confirmed');
        $taxi = $this->svc($b, 'taxi', 'pending');
        app(BookingStatusService::class)->recalculate($b->fresh());
        $this->assertSame('partially_confirmed', $b->fresh()->status);

        $this->delete(route('admin.bookings.services.destroy', [$b, $taxi]))->assertRedirect();
        $this->assertSame('payment_pending', $b->fresh()->status);
    }

    // ----------------------------------------------------------------------------- confirming an arrangement

    public function test_confirming_needs_the_suppliers_confirmation_number(): void
    {
        Notification::fake();
        $this->signInAsSuperAdmin();
        $b = $this->booking();
        $s = $this->svc($b);
        $this->put(route('admin.bookings.services.update', [$b, $s]), ['status' => 'confirmed'])->assertSessionHasErrors('service');
        $this->assertSame('pending', $s->fresh()->status);

        $this->put(route('admin.bookings.services.update', [$b, $s]), ['status' => 'confirmed', 'confirmation_ref' => 'MUN-4471'])->assertSessionHasNoErrors();
        $s = $s->fresh();
        $this->assertSame('confirmed', $s->status);
        $this->assertSame('MUN-4471', $s->confirmation_ref);
        $this->assertNotNull($s->confirmed_at);
        $this->assertNotNull($s->confirmed_by);
    }

    public function test_an_arrangement_of_another_booking_cannot_be_changed(): void
    {
        $this->signInAsSuperAdmin();
        $a = $this->booking();
        $other = $this->svc($this->booking());
        $this->put(route('admin.bookings.services.update', [$a, $other]), ['status' => 'unavailable'])->assertNotFound();
        $this->delete(route('admin.bookings.services.destroy', [$a, $other]))->assertNotFound();
    }

    public function test_unknown_types_and_statuses_are_refused(): void
    {
        $this->signInAsSuperAdmin();
        $b = $this->booking();
        $this->post(route('admin.bookings.services.store', $b), ['type' => 'spaceship', 'name' => 'x'])->assertSessionHasErrors('type');
        $s = $this->svc($b);
        $this->put(route('admin.bookings.services.update', [$b, $s]), ['status' => 'maybe'])->assertSessionHasErrors('status');
    }

    // ----------------------------------------------------------------------------- setting a step by hand

    public function test_staff_can_move_a_booking_through_the_steps_and_each_change_is_logged(): void
    {
        Notification::fake();
        $this->signInAsSuperAdmin();
        $b = $this->booking();
        $this->post(route('admin.bookings.status', $b), ['status' => 'availability_pending', 'note' => 'Checking the dates with the resort.'])->assertSessionHasNoErrors();
        $this->assertSame('availability_pending', $b->fresh()->status);

        $log = BookingStatusLog::where('booking_id', $b->id)->latest('id')->first();
        $this->assertSame(['pending', 'availability_pending', 'staff'], [$log->from_status, $log->to_status, $log->source]);
        $this->assertNotNull($log->changed_by);
        $this->assertSame('Checking the dates with the resort.', $log->note);
    }

    public function test_cancellation_statuses_cannot_be_chosen_by_hand(): void
    {
        $this->signInAsSuperAdmin();
        $b = $this->booking();
        foreach (['cancelled', 'refund_processing', 'cancellation_requested'] as $s) {
            $this->post(route('admin.bookings.status', $b), ['status' => $s])->assertSessionHasErrors('status');
        }
        $this->assertSame('pending', $b->fresh()->status);
    }

    public function test_a_booking_in_cancellation_cannot_be_moved_by_hand(): void
    {
        $this->signInAsSuperAdmin();
        $b = $this->booking(['status' => 'cancellation_requested']);
        $this->post(route('admin.bookings.status', $b), ['status' => 'confirmed'])->assertSessionHasErrors('status');
        $this->assertSame('cancellation_requested', $b->fresh()->status);
    }

    public function test_confirmed_by_hand_needs_every_arrangement_confirmed(): void
    {
        Notification::fake();
        $this->signInAsSuperAdmin();
        $b = $this->booking();
        $this->svc($b, 'hotel', 'confirmed');
        $this->svc($b, 'taxi', 'pending');
        $this->post(route('admin.bookings.status', $b), ['status' => 'confirmed'])->assertSessionHasErrors('status');
        $this->assertNotSame('confirmed', $b->fresh()->status);
    }

    public function test_a_paid_booking_cannot_be_rejected_by_hand(): void
    {
        $this->signInAsSuperAdmin();
        $b = $this->booking();
        $this->pay($b, 1000);
        $this->post(route('admin.bookings.status', $b->fresh()), ['status' => 'rejected'])->assertSessionHasErrors('status');
    }

    public function test_a_rejected_or_completed_booking_stays_that_way(): void
    {
        $this->signInAsSuperAdmin();
        $r = $this->booking(['status' => 'rejected']);
        $this->post(route('admin.bookings.status', $r), ['status' => 'confirmed'])->assertSessionHasErrors('status');
        $c = $this->booking(['status' => 'completed']);
        $this->post(route('admin.bookings.status', $c), ['status' => 'pending'])->assertSessionHasErrors('status');
    }

    public function test_completed_only_after_the_tour_has_ended(): void
    {
        Notification::fake();
        $this->signInAsSuperAdmin();
        $future = $this->booking(['status' => 'confirmed', 'payment_status' => 'paid']);   // departs in 60 days
        $this->post(route('admin.bookings.status', $future), ['status' => 'completed'])->assertSessionHasErrors('status');

        $past = $this->booking(['status' => 'confirmed', 'payment_status' => 'paid']);
        $past->update(['travel_end_date' => now()->subDay()->toDateString()]);
        $this->post(route('admin.bookings.status', $past->fresh()), ['status' => 'completed'])->assertSessionHasNoErrors();
        $this->assertSame('completed', $past->fresh()->status);
    }

    public function test_the_same_status_changes_nothing_and_sends_nothing(): void
    {
        Notification::fake();
        $this->signInAsSuperAdmin();
        $b = $this->booking();
        $this->post(route('admin.bookings.status', $b), ['status' => 'pending'])->assertSessionHasNoErrors();
        $this->assertSame(0, BookingStatusLog::count());
        Notification::assertNothingSent();
    }

    // ----------------------------------------------------------------------------- permission

    public function test_only_staff_with_the_confirm_permission_can_change_status(): void
    {
        $b = $this->booking();
        $this->actingAs($this->userWith(['admin.bookings.view'], 'viewer@example.test', 'Viewer'));
        $this->post(route('admin.bookings.status', $b), ['status' => 'availability_pending'])->assertForbidden();
        $this->post(route('admin.bookings.services.store', $b), ['type' => 'hotel', 'name' => 'x'])->assertForbidden();
        $this->assertSame('pending', $b->fresh()->status);

        $this->actingAs($this->userWith(['admin.bookings.view', 'admin.bookings.confirm'], 'confirmer@example.test', 'Confirmer'));
        Notification::fake();
        $this->post(route('admin.bookings.status', $b), ['status' => 'availability_pending'])->assertSessionHasNoErrors();
        $this->assertSame('availability_pending', $b->fresh()->status);
    }

    // ----------------------------------------------------------------------------- customer emails

    public function test_the_customer_is_emailed_on_each_change_with_the_new_status(): void
    {
        Notification::fake();
        $this->signInAsSuperAdmin();
        $b = $this->booking();
        $this->post(route('admin.bookings.status', $b), ['status' => 'availability_pending']);

        Notification::assertSentOnDemand(BookingStatusNotification::class, function ($n, $channels, AnonymousNotifiable $to) use ($b) {
            $mail = $n->toMail($to);

            return array_key_exists($b->user->email, $to->routes['mail'])
                && str_contains($mail->subject, $b->reference) && str_contains($mail->subject, 'Availability verification pending');
        });
        $this->assertNotNull(BookingStatusLog::latest('id')->first()->customer_notified_at);
    }

    public function test_the_email_goes_to_the_lead_traveler_when_there_is_no_customer_account(): void
    {
        Notification::fake();
        $this->signInAsSuperAdmin();
        $b = $this->booking(['user_id' => null]);
        $this->post(route('admin.bookings.status', $b), ['status' => 'availability_pending']);
        Notification::assertSentOnDemand(BookingStatusNotification::class, fn ($n, $c, AnonymousNotifiable $to) => array_key_exists('lead@example.test', $to->routes['mail']));
    }

    public function test_no_email_address_is_recorded_not_fatal(): void
    {
        Notification::fake();
        $this->signInAsSuperAdmin();
        $b = $this->booking(['user_id' => null]);
        $b->travelers()->update(['email' => null]);
        $this->post(route('admin.bookings.status', $b), ['status' => 'availability_pending'])->assertSessionHasNoErrors();
        $this->assertSame('availability_pending', $b->fresh()->status);
        $this->assertNotNull(BookingStatusLog::latest('id')->first()->notify_error);
        Notification::assertNothingSent();
    }

    public function test_a_mail_failure_never_undoes_the_status_change(): void
    {
        $this->signInAsSuperAdmin();
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1]);   // nothing listens here
        $b = $this->booking();
        $this->post(route('admin.bookings.status', $b), ['status' => 'availability_pending'])->assertSessionHasNoErrors();
        $this->assertSame('availability_pending', $b->fresh()->status);
        $log = BookingStatusLog::latest('id')->first();
        $this->assertNull($log->customer_notified_at);
        $this->assertNotNull($log->notify_error);
    }

    public function test_every_status_has_a_plain_sentence(): void
    {
        foreach (BookingStatusService::MANUAL as $s) {
            $this->assertNotSame('The status of your booking has changed.', BookingStatusNotification::messageFor($s), $s);
        }
    }

    // ----------------------------------------------------------------------------- cancellation statuses

    public function test_the_cancellation_steps_are_refund_processing_then_cancelled_without_status_emails(): void
    {
        Notification::fake();
        $this->artisan('cancellation:apply-client-rules', ['--confirm' => true])->assertSuccessful();
        $b = $this->booking(['status' => 'supplier_pending']);
        $this->pay($b, 1000);
        $b = $b->fresh();

        $req = app(CancellationRequestService::class)->open($b, null, 'The customer changed plans.');
        $this->assertSame('cancellation_requested', $b->fresh()->status);

        $admin = User::factory()->create();
        app(CancellationDecisionService::class)->approve($req, $admin);
        $this->assertSame('refund_processing', $b->fresh()->status);

        $this->assertSame(['cancellation_requested', 'refund_processing'], BookingStatusLog::where('booking_id', $b->id)->orderBy('id')->pluck('to_status')->all());
        Notification::assertNotSentTo(new AnonymousNotifiable(), BookingStatusNotification::class);   // the cancellation email covers it
    }

    public function test_a_rejected_cancellation_returns_the_booking_to_the_step_it_was_in(): void
    {
        Notification::fake();
        $this->artisan('cancellation:apply-client-rules', ['--confirm' => true])->assertSuccessful();
        $b = $this->booking(['status' => 'supplier_pending']);
        $req = app(CancellationRequestService::class)->open($b, null, 'The customer changed plans.');
        app(CancellationDecisionService::class)->reject($req, User::factory()->create(), 'Not accepted this time.');
        $this->assertSame('supplier_pending', $b->fresh()->status);
    }

    public function test_a_refund_processing_booking_no_longer_holds_seats(): void
    {
        $b = $this->booking(['status' => 'refund_processing']);
        $left = app(\App\Services\Bookings\BookingEngine::class)->quote(Tour::find($b->tour_id), TourDeparture::find($b->tour_departure_id), 1, false)->seatsLeft;
        $this->assertSame(10, $left);
    }

    // ----------------------------------------------------------------------------- the page

    public function test_the_booking_page_shows_progress_arrangements_and_history(): void
    {
        Notification::fake();
        $this->signInAsSuperAdmin();
        $b = $this->booking();
        $this->svc($b, 'houseboat');
        app(BookingStatusService::class)->recalculate($b->fresh());

        $this->get(route('admin.bookings.show', $b))->assertOk()
            ->assertSee('Booking progress')->assertSee('Houseboat stay')->assertSee('Supplier confirmation pending')->assertSee('Add arrangement');
    }

    public function test_the_list_filter_and_badge_know_the_new_statuses(): void
    {
        $this->signInAsSuperAdmin();
        $this->booking(['status' => 'partially_confirmed']);
        $this->get(route('admin.bookings.index', ['status' => 'partially_confirmed']))->assertOk()->assertSee('Partially confirmed');
    }
}

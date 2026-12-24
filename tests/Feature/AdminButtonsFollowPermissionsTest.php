<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SignsInAsStaff;
use Tests\TestCase;

/** A button or link is shown only when the role may open where it goes. */
class AdminButtonsFollowPermissionsTest extends TestCase
{
    use RefreshDatabase;
    use SignsInAsStaff;

    public function test_payments_pages_hide_what_the_role_cannot_open(): void
    {
        $b = Booking::factory()->create(['currency' => 'USD', 'total_amount' => 500, 'status' => 'confirmed']);
        $p = Payment::factory()->create(['booking_id' => $b->id]);

        // Staff who may only view payments
        $this->actingAs($this->userWith(['admin.payments.view'], 'staff1@example.test', 'Payments only'));
        $this->get(route('admin.payments.index'))->assertOk()
            ->assertDontSee('Payment activity')
            ->assertDontSee(route('admin.payments.events'), false)
            ->assertDontSee(route('admin.bookings.show', $b->id), false);
        $this->get(route('admin.payments.show', $p))->assertOk()
            ->assertDontSee(route('admin.payments.events'), false)
            ->assertDontSee(route('admin.bookings.show', $b), false);
        $this->get(route('admin.payments.events'))->assertForbidden();

        // With the extra permissions the same buttons appear
        $this->actingAs($this->userWith(['admin.payments.view', 'admin.payments.events.view', 'admin.bookings.view'], 'staff2@example.test', 'Payments plus'));
        $this->get(route('admin.payments.index'))->assertOk()
            ->assertSee('Payment activity')
            ->assertSee(route('admin.payments.events'), false)
            ->assertSee(route('admin.bookings.show', $b->id), false);
        $this->get(route('admin.payments.show', $p))->assertOk()
            ->assertSee(route('admin.bookings.show', $b), false);
        $this->get(route('admin.payments.events'))->assertOk();
    }
}

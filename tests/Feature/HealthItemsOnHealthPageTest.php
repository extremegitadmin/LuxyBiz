<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingHealthItem;
use App\Models\BookingTraveler;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SignsInAsStaff;
use Tests\TestCase;

/** The master entries a customer ticked on the booking page are shown on the restricted Health and intake page, and nowhere else. */
class HealthItemsOnHealthPageTest extends TestCase
{
    use RefreshDatabase;
    use SignsInAsStaff;

    private function booking(): Booking
    {
        $b = Booking::factory()->create(['user_id' => User::factory()->create()->id]);
        BookingTraveler::factory()->lead()->create(['booking_id' => $b->id, 'full_name' => 'Mariam Said']);
        BookingHealthItem::create(['booking_id' => $b->id, 'health_intake_item_id' => null, 'name' => 'Diabetes']);
        BookingHealthItem::create(['booking_id' => $b->id, 'health_intake_item_id' => null, 'name' => 'Asthma']);

        return $b;
    }

    public function test_the_health_page_lists_the_ticked_entries(): void
    {
        $b = $this->booking();
        $viewer = $this->userWith(['admin.health.view'], 'hv' . uniqid() . '@example.test', 'Health viewer');

        $this->actingAs($viewer)->get(route('admin.health.show', $b))->assertOk()->assertSee('Diabetes')->assertSee('Asthma');
    }

    public function test_the_ticked_entries_are_not_on_the_plain_booking_page(): void
    {
        $b = $this->booking();
        $staff = $this->userWith(['admin.bookings.view'], 'bv' . uniqid() . '@example.test', 'Booking viewer');

        $this->actingAs($staff)->get(route('admin.bookings.show', $b))->assertOk()->assertDontSee('Diabetes')->assertDontSee('Asthma');
    }

    public function test_deleting_a_master_entry_keeps_the_name_on_the_booking(): void
    {
        $item = \App\Models\HealthIntakeItem::create(['name' => 'Temporary entry', 'sort_order' => 99, 'is_active' => true]);
        $b = Booking::factory()->create(['user_id' => User::factory()->create()->id]);
        BookingHealthItem::create(['booking_id' => $b->id, 'health_intake_item_id' => $item->id, 'name' => $item->name]);

        $item->delete();

        $row = $b->healthItems()->first();
        $this->assertSame('Temporary entry', $row->name);
        $this->assertNull($row->health_intake_item_id);
    }
}

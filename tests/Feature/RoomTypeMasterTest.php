<?php

namespace Tests\Feature;

use App\Models\RoomType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SignsInAsStaff;
use Tests\TestCase;

class RoomTypeMasterTest extends TestCase
{
    use RefreshDatabase, SignsInAsStaff;

    public function test_the_two_base_rooms_exist_after_migrating(): void
    {
        $single = RoomType::where('code', 'single')->firstOrFail();
        $twin = RoomType::where('code', 'twin')->firstOrFail();

        $this->assertSame(1, $single->adults);
        $this->assertSame(2, $twin->adults);
        $this->assertSame('percent', $twin->second_adult_mode);
        $this->assertSame('50.00', (string) $twin->second_adult_value);
        $this->assertTrue($single->is_system && $twin->is_system);
    }

    public function test_second_adult_amount_percent_flat_and_single(): void
    {
        $twin = RoomType::where('code', 'twin')->first();
        $this->assertSame(500.0, $twin->secondAdultAmount(1000));
        $this->assertSame(700.0, $twin->secondAdultAmount(1400));

        $twin->update(['second_adult_mode' => 'flat', 'second_adult_value' => 450]);
        $this->assertSame(450.0, $twin->fresh()->secondAdultAmount(1000));
        $this->assertSame(450.0, $twin->fresh()->secondAdultAmount(2000), 'a flat amount does not depend on the tier price');

        $this->assertSame(0.0, RoomType::where('code', 'single')->first()->secondAdultAmount(1000));
    }

    public function test_store_creates_a_room_type_with_a_code_from_the_name(): void
    {
        $this->signInAsSuperAdmin();
        $this->post(route('admin.room-types.store'), [
            'name' => 'Family Suite', 'adults' => 2, 'second_adult_mode' => 'flat', 'second_adult_value' => 600,
            'free_children' => 2, 'extra_child_fee' => 75,
        ])->assertSessionHasNoErrors();

        $t = RoomType::where('code', 'family-suite')->firstOrFail();
        $this->assertSame('Family Suite', $t->name);
        $this->assertSame(2, $t->free_children);
        $this->assertSame('75.00', (string) $t->extra_child_fee);
        $this->assertFalse($t->is_system);
        $this->assertSame(3, $t->sort_order);
    }

    public function test_two_adult_rooms_need_a_mode_and_value_and_percent_is_capped(): void
    {
        $this->signInAsSuperAdmin();
        $base = ['name' => 'Suite', 'adults' => 2, 'free_children' => 1];

        $this->post(route('admin.room-types.store'), $base)->assertSessionHasErrors(['second_adult_mode', 'second_adult_value']);
        $this->post(route('admin.room-types.store'), $base + ['second_adult_mode' => 'percent', 'second_adult_value' => 150])->assertSessionHasErrors('second_adult_value');
        $this->post(route('admin.room-types.store'), $base + ['second_adult_mode' => 'weird', 'second_adult_value' => 10])->assertSessionHasErrors('second_adult_mode');
        $this->post(route('admin.room-types.store'), $base + ['second_adult_mode' => 'flat', 'second_adult_value' => -5])->assertSessionHasErrors('second_adult_value');
        $this->assertNull(RoomType::where('code', 'suite')->first());
    }

    public function test_one_adult_rooms_ignore_any_second_adult_setting(): void
    {
        $this->signInAsSuperAdmin();
        $this->post(route('admin.room-types.store'), [
            'name' => 'Cabin', 'adults' => 1, 'second_adult_mode' => 'flat', 'second_adult_value' => 300, 'free_children' => 0,
        ])->assertSessionHasNoErrors();

        $t = RoomType::where('code', 'cabin')->first();
        $this->assertNull($t->second_adult_mode);
        $this->assertNull($t->second_adult_value);
    }

    public function test_codes_must_be_unique(): void
    {
        $this->signInAsSuperAdmin();
        $this->post(route('admin.room-types.store'), ['name' => 'Single', 'adults' => 1, 'free_children' => 1])->assertSessionHasErrors('code');
        $this->assertSame(1, RoomType::where('code', 'single')->count());
    }

    public function test_update_changes_the_rule_but_never_the_code(): void
    {
        $this->signInAsSuperAdmin();
        $twin = RoomType::where('code', 'twin')->first();

        $this->put(route('admin.room-types.update', $twin), [
            'name' => 'Twin Sharing', 'code' => 'hacked', 'second_adult_mode' => 'flat', 'second_adult_value' => 450,
            'free_children' => 1, 'extra_child_fee' => 60, 'adults' => 1,
        ])->assertSessionHasNoErrors();

        $twin->refresh();
        $this->assertSame('twin', $twin->code);
        $this->assertSame(2, $twin->adults, 'a base room keeps its adult count');
        $this->assertSame('flat', $twin->second_adult_mode);
        $this->assertSame('450.00', (string) $twin->second_adult_value);
        $this->assertSame('60.00', (string) $twin->extra_child_fee);
    }

    public function test_base_rooms_cannot_be_deleted_or_switched_off(): void
    {
        $this->signInAsSuperAdmin();
        $twin = RoomType::where('code', 'twin')->first();

        $this->delete(route('admin.room-types.destroy', $twin))->assertSessionHasErrors('delete');
        $this->assertNotNull($twin->fresh());

        $this->put(route('admin.room-types.update', $twin), [
            'name' => 'Twin-Sharing Room', 'second_adult_mode' => 'percent', 'second_adult_value' => 50, 'free_children' => 1,
        ])->assertSessionHasNoErrors(); // is_active not sent
        $this->assertTrue($twin->fresh()->is_active);
    }

    public function test_custom_room_types_can_be_switched_off_and_deleted(): void
    {
        $this->signInAsSuperAdmin();
        $t = RoomType::create(['code' => 'cabin', 'name' => 'Cabin', 'adults' => 1, 'free_children' => 0, 'is_active' => true, 'sort_order' => 9]);

        $this->put(route('admin.room-types.update', $t), ['name' => 'Cabin', 'adults' => 1, 'free_children' => 0])->assertSessionHasNoErrors();
        $this->assertFalse($t->fresh()->is_active);
        $this->assertFalse(RoomType::active()->get()->contains('code', 'cabin'));

        $this->delete(route('admin.room-types.destroy', $t))->assertSessionHasNoErrors();
        $this->assertNull(RoomType::where('code', 'cabin')->first());
    }

    public function test_page_lists_the_room_types(): void
    {
        $this->signInAsSuperAdmin();
        $this->get(route('admin.room-types.index'))->assertOk()->assertSee('Single Room')->assertSee('Twin-Sharing Room');
    }

    public function test_permissions_are_enforced(): void
    {
        $this->actingAs($this->userWith(['admin.room_types.view'], 'v@example.test', 'Viewer'));
        $this->get(route('admin.room-types.index'))->assertOk();
        $this->post(route('admin.room-types.store'), ['name' => 'X', 'adults' => 1, 'free_children' => 1])->assertForbidden();
        $this->delete(route('admin.room-types.destroy', RoomType::where('code', 'twin')->first()))->assertForbidden();

        $this->actingAs($this->userWith([], 'n@example.test', 'Nobody'));
        $this->get(route('admin.room-types.index'))->assertForbidden();
    }
}

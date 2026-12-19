<?php

namespace Tests\Feature;

use App\Models\HealthIntakeMaster;
use App\Models\TravelCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SignsInAsStaff;
use Tests\TestCase;

class TravelMastersTest extends TestCase
{
    use RefreshDatabase, SignsInAsStaff;

    public function test_the_four_categories_exist_after_migrating(): void
    {
        $this->assertSame(['Single' => 1, 'Couple' => 2, 'Family' => 4, 'Group' => 6], TravelCategory::pluck('members_included', 'name')->all());
        $this->assertSame(1, HealthIntakeMaster::count());
    }

    public function test_add_edit_and_delete_a_category(): void
    {
        $this->signInAsSuperAdmin();
        $this->get(route('admin.travel-categories.index'))->assertOk()->assertSee('Couple');

        $this->post(route('admin.travel-categories.store'), ['name' => 'Honeymoon', 'members_included' => 2])->assertSessionHasNoErrors();
        $c = TravelCategory::where('name', 'Honeymoon')->firstOrFail();
        $this->put(route('admin.travel-categories.update', $c), ['name' => 'Honeymoon Duo', 'members_included' => 3])->assertSessionHasNoErrors();
        $this->assertSame(3, $c->fresh()->members_included);
        $this->assertSame('Honeymoon Duo', $c->fresh()->name);
        $this->delete(route('admin.travel-categories.destroy', $c))->assertSessionHasNoErrors();
        $this->assertNull(TravelCategory::find($c->id));
    }

    public function test_the_two_fields_are_checked(): void
    {
        $this->signInAsSuperAdmin();
        $this->post(route('admin.travel-categories.store'), ['name' => '', 'members_included' => 2])->assertSessionHasErrors('name');
        $this->post(route('admin.travel-categories.store'), ['name' => 'X', 'members_included' => 0])->assertSessionHasErrors('members_included');
        $this->post(route('admin.travel-categories.store'), ['name' => 'X', 'members_included' => 'abc'])->assertSessionHasErrors('members_included');
        $this->post(route('admin.travel-categories.store'), ['name' => 'couple', 'members_included' => 2])->assertSessionHasErrors('name');   // already there
        $this->assertSame(4, TravelCategory::count());
        $c = TravelCategory::where('name', 'Family')->first();
        $this->put(route('admin.travel-categories.update', $c), ['name' => 'Family', 'members_included' => 5])->assertSessionHasNoErrors();   // own name is fine
        $this->assertSame(5, $c->fresh()->members_included);
    }

    public function test_permissions_decide_who_can_see_and_change(): void
    {
        $viewer = $this->userWith(['admin.travel_categories.view', 'admin.health_intake_master.view'], 'v@example.test', 'Viewer');
        $this->actingAs($viewer)->get(route('admin.travel-categories.index'))->assertOk();
        $this->actingAs($viewer)->post(route('admin.travel-categories.store'), ['name' => 'Z', 'members_included' => 2])->assertForbidden();
        $this->actingAs($viewer)->put(route('admin.health-intake-master.update'), ['content' => 'hello'])->assertForbidden();
        $this->actingAs($viewer)->get(route('admin.health-intake-master.edit'))->assertOk();

        $nobody = $this->userWith([], 'n@example.test', 'Nobody');
        $this->actingAs($nobody)->get(route('admin.travel-categories.index'))->assertForbidden();
        $this->actingAs($nobody)->get(route('admin.health-intake-master.edit'))->assertForbidden();
    }

    public function test_health_intake_text_saves_in_one_row(): void
    {
        $this->signInAsSuperAdmin();
        $this->get(route('admin.health-intake-master.edit'))->assertOk()->assertSee('<textarea', false);
        $this->put(route('admin.health-intake-master.update'), ['content' => "Tell us about allergies.\nMedicines you take."])->assertSessionHasNoErrors();
        $this->assertSame(1, HealthIntakeMaster::count());
        $this->assertSame("Tell us about allergies.\nMedicines you take.", HealthIntakeMaster::current()->content);
        $this->get(route('admin.health-intake-master.edit'))->assertSee('Tell us about allergies.');

        $this->put(route('admin.health-intake-master.update'), ['content' => ''])->assertSessionHasNoErrors();
        $this->assertNull(HealthIntakeMaster::current()->content);
        $this->put(route('admin.health-intake-master.update'), ['content' => str_repeat('a', 5001)])->assertSessionHasErrors('content');
    }
}

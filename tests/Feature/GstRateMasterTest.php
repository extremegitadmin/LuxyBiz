<?php

namespace Tests\Feature;

use App\Models\GstRate;
use App\Services\Masters\GstRateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\SignsInAsStaff;
use Tests\TestCase;

class GstRateMasterTest extends TestCase
{
    use RefreshDatabase, SignsInAsStaff;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-01 10:00:00');
        GstRate::query()->delete(); // remove the 5% default so each test sets its own periods
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function rate(string $pct, string $from, ?string $to): GstRate
    {
        return GstRate::create(['rate' => $pct, 'valid_from' => $from, 'valid_to' => $to]);
    }

    private function svc(): GstRateService
    {
        return app(GstRateService::class);
    }

    public function test_the_migration_seeds_a_5_percent_open_ended_default(): void
    {
        \Illuminate\Support\Facades\Schema::dropIfExists('gst_rates');
        (require base_path('database/migrations/2026_12_07_110000_create_gst_rates_table.php'))->up();

        $this->assertSame(1, GstRate::count());
        $r = GstRate::first();
        $this->assertSame('5.00', (string) $r->rate);
        $this->assertNull($r->valid_to);
    }

    public function test_rate_on_picks_the_period_that_covers_the_day_including_both_edges(): void
    {
        $this->rate('5', '2026-10-01', '2026-12-30');
        $this->rate('12', '2027-01-01', '2027-03-30');

        $this->assertSame('5.00', (string) $this->svc()->rateOn('2026-10-01')->rate);
        $this->assertSame('5.00', (string) $this->svc()->rateOn('2026-12-30')->rate);
        $this->assertSame('12.00', (string) $this->svc()->rateOn('2027-01-01')->rate);
        $this->assertSame('12.00', (string) $this->svc()->rateOn('2027-03-30')->rate);
        $this->assertNull($this->svc()->rateOn('2026-12-31'), 'the gap day has no rate');
        $this->assertNull($this->svc()->rateOn('2026-09-30'));
        $this->assertNull($this->svc()->rateOn('2027-03-31'));
    }

    public function test_open_ended_rate_covers_every_later_day(): void
    {
        $this->rate('18', '2027-04-01', null);
        $this->assertSame('18.00', (string) $this->svc()->rateOn('2035-06-15')->rate);
        $this->assertNull($this->svc()->rateOn('2027-03-31'));
    }

    /** @dataProvider overlapCases */
    public function test_overlap_detection(string $from, ?string $to, bool $expectOverlap): void
    {
        $this->rate('5', '2026-10-01', '2026-12-30');

        $this->assertSame($expectOverlap, $this->svc()->overlapping($from, $to)->isNotEmpty());
    }

    public static function overlapCases(): array
    {
        return [
            'identical period' => ['2026-10-01', '2026-12-30', true],
            'shares the last day' => ['2026-12-30', '2027-03-31', true],
            'shares the first day' => ['2026-09-01', '2026-10-01', true],
            'inside' => ['2026-11-01', '2026-11-30', true],
            'spans it' => ['2026-09-01', '2027-02-01', true],
            'open ended starting inside' => ['2026-11-15', null, true],
            'open ended starting before' => ['2026-01-01', null, true],
            'starts the day after it ends' => ['2026-12-31', '2027-03-31', false],
            'ends the day before it starts' => ['2026-08-01', '2026-09-30', false],
            'far later' => ['2027-06-01', null, false],
        ];
    }

    public function test_gaps_are_reported_between_periods(): void
    {
        $this->rate('5', '2026-10-01', '2026-12-30');
        $this->rate('12', '2027-01-01', '2027-03-30');
        $this->rate('18', '2027-03-31', null);

        $gaps = $this->svc()->gaps();
        $this->assertCount(1, $gaps);
        $this->assertSame('2026-12-31', $gaps[0]['from']->toDateString());
        $this->assertSame('2026-12-31', $gaps[0]['to']->toDateString());
    }

    public function test_no_gap_when_periods_follow_each_other_directly(): void
    {
        $this->rate('5', '2026-10-01', '2026-12-31');
        $this->rate('12', '2027-01-01', null);
        $this->assertSame([], $this->svc()->gaps());
    }

    public function test_store_adds_a_rate_and_records_who_made_it(): void
    {
        $user = $this->signInAsSuperAdmin();
        $this->post(route('admin.gst-rates.store'), ['rate' => '5', 'valid_from' => '2026-10-01', 'valid_to' => '2026-12-30', 'note' => 'GO 12/2026'])
            ->assertSessionHasNoErrors();

        $r = GstRate::first();
        $this->assertSame('5.00', (string) $r->rate);
        $this->assertSame('2026-10-01', $r->valid_from->toDateString());
        $this->assertSame('2026-12-30', $r->valid_to->toDateString());
        $this->assertSame($user->id, $r->created_by);
    }

    public function test_store_refuses_overlapping_periods_and_names_the_clash(): void
    {
        $this->signInAsSuperAdmin();
        $this->rate('5', '2026-10-01', '2026-12-30');

        $this->post(route('admin.gst-rates.store'), ['rate' => '12', 'valid_from' => '2026-12-30', 'valid_to' => '2027-03-30'])
            ->assertSessionHasErrors('valid_from');
        $this->assertSame(1, GstRate::count());
        $this->assertStringContainsString('30 Dec 2026', session('errors')->first('valid_from'));
    }

    public function test_store_accepts_the_day_after_and_refuses_a_second_open_ended_rate(): void
    {
        $this->signInAsSuperAdmin();
        $this->rate('5', '2026-10-01', '2026-12-30');

        $this->post(route('admin.gst-rates.store'), ['rate' => '12', 'valid_from' => '2026-12-31', 'valid_to' => null])
            ->assertSessionHasNoErrors();
        $this->post(route('admin.gst-rates.store'), ['rate' => '18', 'valid_from' => '2030-01-01', 'valid_to' => null])
            ->assertSessionHasErrors('valid_from');
        $this->assertSame(2, GstRate::count());
    }

    public function test_store_validates_dates_and_percentage(): void
    {
        $this->signInAsSuperAdmin();
        $this->post(route('admin.gst-rates.store'), ['rate' => '5', 'valid_from' => '2026-12-30', 'valid_to' => '2026-12-01'])->assertSessionHasErrors('valid_to');
        $this->post(route('admin.gst-rates.store'), ['rate' => '101', 'valid_from' => '2026-01-01'])->assertSessionHasErrors('rate');
        $this->post(route('admin.gst-rates.store'), ['rate' => '-1', 'valid_from' => '2026-01-01'])->assertSessionHasErrors('rate');
        $this->post(route('admin.gst-rates.store'), ['rate' => '5.123', 'valid_from' => '2026-01-01'])->assertSessionHasErrors('rate');
        $this->post(route('admin.gst-rates.store'), ['rate' => '', 'valid_from' => ''])->assertSessionHasErrors(['rate', 'valid_from']);
        $this->assertSame(0, GstRate::count());
    }

    public function test_editing_a_future_rate_checks_overlap_but_ignores_itself(): void
    {
        $this->signInAsSuperAdmin();
        $this->rate('5', '2026-10-01', '2026-12-30');
        $future = $this->rate('12', '2027-01-01', '2027-03-30');

        // moving it onto the earlier period is refused
        $this->put(route('admin.gst-rates.update', $future), ['rate' => '12', 'valid_from' => '2026-12-15', 'valid_to' => '2027-03-30'])
            ->assertSessionHasErrors('valid_from');
        // saving it unchanged (it overlaps only itself) is fine, and a new rate is saved
        $this->put(route('admin.gst-rates.update', $future), ['rate' => '13.5', 'valid_from' => '2027-01-01', 'valid_to' => '2027-03-30'])
            ->assertSessionHasNoErrors();
        $this->assertSame('13.50', (string) $future->fresh()->rate);
    }

    public function test_a_started_rate_keeps_its_rate_and_start_date(): void
    {
        $this->signInAsSuperAdmin();
        $started = $this->rate('5', '2026-10-01', null);

        $this->put(route('admin.gst-rates.update', $started), ['rate' => '99', 'valid_from' => '2020-01-01', 'valid_to' => '2026-12-31', 'note' => 'closed'])
            ->assertSessionHasNoErrors();

        $started->refresh();
        $this->assertSame('5.00', (string) $started->rate, 'rate is locked once the period has started');
        $this->assertSame('2026-10-01', $started->valid_from->toDateString());
        $this->assertSame('2026-12-31', $started->valid_to->toDateString());
        $this->assertSame('closed', $started->note);
    }

    public function test_a_started_rate_cannot_be_ended_in_the_past(): void
    {
        $this->signInAsSuperAdmin();
        $started = $this->rate('5', '2026-10-01', null);

        $this->put(route('admin.gst-rates.update', $started), ['valid_to' => '2026-11-15'])->assertSessionHasErrors('valid_to');
        $this->assertNull($started->fresh()->valid_to);
    }

    public function test_closing_the_old_rate_then_adding_the_next_works(): void
    {
        $this->signInAsSuperAdmin();
        $old = $this->rate('5', '2026-10-01', null);

        $this->post(route('admin.gst-rates.store'), ['rate' => '12', 'valid_from' => '2027-01-01'])->assertSessionHasErrors('valid_from');
        $this->put(route('admin.gst-rates.update', $old), ['valid_to' => '2026-12-31'])->assertSessionHasNoErrors();
        $this->post(route('admin.gst-rates.store'), ['rate' => '12', 'valid_from' => '2027-01-01'])->assertSessionHasNoErrors();

        $this->assertSame('5.00', (string) $this->svc()->rateOn('2026-12-31')->rate);
        $this->assertSame('12.00', (string) $this->svc()->rateOn('2027-01-01')->rate);
    }

    public function test_started_rates_cannot_be_deleted_but_future_ones_can(): void
    {
        $this->signInAsSuperAdmin();
        $started = $this->rate('5', '2026-10-01', '2026-12-30');
        $future = $this->rate('12', '2027-01-01', null);

        $this->delete(route('admin.gst-rates.destroy', $started))->assertSessionHasErrors('delete');
        $this->delete(route('admin.gst-rates.destroy', $future))->assertSessionHasNoErrors();

        $this->assertNotNull($started->fresh());
        $this->assertNull(GstRate::find($future->id));
    }

    public function test_index_warns_about_gaps_and_a_missing_rate_today(): void
    {
        $this->signInAsSuperAdmin();
        $this->rate('5', '2026-10-01', '2026-11-30');
        $this->rate('12', '2027-01-01', null);

        $this->get(route('admin.gst-rates.index'))->assertOk()
            ->assertSee('No GST rate covers today')
            ->assertSee('01 Dec 2026')
            ->assertSee('31 Dec 2026');
    }

    public function test_index_shows_todays_rate(): void
    {
        $this->signInAsSuperAdmin();
        $this->rate('5', '2026-10-01', null);

        $this->get(route('admin.gst-rates.index'))->assertOk()->assertSee('GST applied today')->assertDontSee('No GST rate covers today');
    }

    public function test_permissions_are_enforced(): void
    {
        $viewer = $this->userWith(['admin.gst_rates.view'], 'v@example.test', 'Viewer');
        $this->actingAs($viewer);
        $this->get(route('admin.gst-rates.index'))->assertOk();
        $this->post(route('admin.gst-rates.store'), ['rate' => '5', 'valid_from' => '2026-01-01'])->assertForbidden();
        $this->assertSame(0, GstRate::count());

        $none = $this->userWith([], 'n@example.test', 'Nobody');
        $this->actingAs($none);
        $this->get(route('admin.gst-rates.index'))->assertForbidden();
    }
}

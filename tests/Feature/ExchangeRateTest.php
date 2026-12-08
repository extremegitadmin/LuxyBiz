<?php

namespace Tests\Feature;

use App\Models\ExchangeRate;
use App\Services\Currency\ExchangeRateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ExchangeRateTest extends TestCase
{
    use RefreshDatabase;

    private function api(array $rates = ['USD' => 0.012, 'EUR' => 0.0109, 'GBP' => 0.0094, 'AUD' => 0.0185, 'CAD' => 0.0168, 'SGD' => 0.0159, 'AED' => 0.044]): void
    {
        Http::fake(['*frankfurter*' => Http::response(['amount' => 1, 'base' => 'INR', 'date' => '2026-12-08', 'rates' => $rates])]);
    }

    public function test_refresh_saves_every_supported_currency_with_inr_as_the_base(): void
    {
        $this->api();
        $this->assertSame(7, app(ExchangeRateService::class)->refresh());

        $this->assertSame('0.01200000', ExchangeRate::where('currency', 'USD')->value('rate'));
        $this->assertSame('2026-12-08', ExchangeRate::where('currency', 'USD')->first()->rate_date->toDateString());
        Http::assertSent(fn ($r) => $r['base'] === 'INR' && str_contains($r['symbols'], 'USD') && ! str_contains($r['symbols'], 'INR'));
    }

    public function test_inr_is_always_one_and_never_calls_the_api(): void
    {
        Http::fake();
        $this->assertSame(1.0, app(ExchangeRateService::class)->rateFor('INR')['rate']);
        Http::assertNothingSent();
    }

    public function test_a_fresh_saved_rate_is_used_without_calling_the_api(): void
    {
        Http::fake();
        ExchangeRate::create(['currency' => 'USD', 'rate' => '0.012', 'fetched_at' => now()->subHours(2)]);
        $r = app(ExchangeRateService::class)->rateFor('usd');
        $this->assertSame(0.012, $r['rate']);
        $this->assertFalse($r['stale']);
        Http::assertNothingSent();
    }

    public function test_an_old_rate_is_refreshed_when_used(): void
    {
        $this->api(['USD' => 0.013]);
        ExchangeRate::create(['currency' => 'USD', 'rate' => '0.012', 'fetched_at' => now()->subHours(30)]);
        $this->assertSame(0.013, app(ExchangeRateService::class)->rateFor('USD')['rate']);
    }

    public function test_when_the_api_is_down_the_last_saved_rate_is_used_and_marked_stale(): void
    {
        Http::fake(['*' => Http::response('down', 500)]);
        ExchangeRate::create(['currency' => 'USD', 'rate' => '0.012', 'fetched_at' => now()->subDays(1)]);
        $r = app(ExchangeRateService::class)->rateFor('USD');
        $this->assertSame(0.012, $r['rate']);
        $this->assertTrue($r['stale']);
        $this->assertFalse($r['old']);
    }

    public function test_a_connection_error_also_falls_back(): void
    {
        Http::fake(fn () => throw new \Illuminate\Http\Client\ConnectionException('timeout'));
        ExchangeRate::create(['currency' => 'GBP', 'rate' => '0.0094', 'fetched_at' => now()->subDays(5)]);
        $r = app(ExchangeRateService::class)->rateFor('GBP');
        $this->assertSame(0.0094, $r['rate']);
        $this->assertTrue($r['stale']);
        $this->assertTrue($r['old']);   // older than 3 days: staff are told
    }

    public function test_with_no_saved_rate_and_no_api_the_customer_gets_a_clear_message(): void
    {
        Http::fake(['*' => Http::response('down', 500)]);
        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('not available');
        app(ExchangeRateService::class)->rateFor('USD');
    }

    public function test_a_failed_refresh_never_overwrites_the_saved_rates(): void
    {
        Http::fake(['*' => Http::response('down', 503)]);
        ExchangeRate::create(['currency' => 'USD', 'rate' => '0.012', 'fetched_at' => now()->subDay()]);
        $this->assertSame(0, app(ExchangeRateService::class)->refresh());
        $this->assertSame('0.01200000', ExchangeRate::where('currency', 'USD')->value('rate'));
    }

    public function test_bad_numbers_and_unknown_currencies_from_the_provider_are_ignored(): void
    {
        $this->api(['USD' => 0, 'EUR' => 'abc', 'GBP' => -1, 'JPY' => 150, 'AUD' => 0.0185]);
        $this->assertSame(1, app(ExchangeRateService::class)->refresh());
        $this->assertSame(['AUD'], ExchangeRate::pluck('currency')->all());
    }

    public function test_a_currency_we_do_not_sell_in_is_refused(): void
    {
        $this->expectException(\DomainException::class);
        app(ExchangeRateService::class)->rateFor('JPY');
    }

    public function test_the_v2_answer_shape_is_understood(): void
    {
        Http::fake(['*' => Http::response([['date' => '2026-12-08', 'base' => 'INR', 'quote' => 'USD', 'rate' => 0.012]])]);
        $this->assertSame(1, app(ExchangeRateService::class)->refresh());
    }

    public function test_convert_rounds_to_two_decimals(): void
    {
        ExchangeRate::create(['currency' => 'USD', 'rate' => '0.01234567', 'fetched_at' => now()]);
        $c = app(ExchangeRateService::class)->convertFromInr(10000, 'USD');
        $this->assertSame(123.46, $c['amount']);
        $this->assertSame(0.01234567, $c['rate']);
    }

    public function test_the_command_refreshes_and_reports_failure(): void
    {
        $this->api();
        $this->artisan('rates:refresh')->expectsOutputToContain('Saved 7')->assertSuccessful();
    }

    public function test_the_command_fails_loudly_when_nothing_was_saved(): void
    {
        Http::fake(['*' => Http::response('down', 500)]);
        $this->artisan('rates:refresh')->assertFailed();
    }
}

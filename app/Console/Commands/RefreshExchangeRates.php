<?php

namespace App\Console\Commands;

use App\Services\Currency\ExchangeRateService;
use Illuminate\Console\Command;

class RefreshExchangeRates extends Command
{
    protected $signature = 'rates:refresh';

    protected $description = 'Fetch today\'s exchange rates (INR base) and save them. Keeps the last saved rates if the provider is down.';

    public function handle(ExchangeRateService $rates): int
    {
        $n = $rates->refresh();
        if ($n === 0) {
            $this->warn('No rates were saved. The last saved rates stay in use.');

            return self::FAILURE;
        }
        $this->info("Saved $n exchange rates.");

        return self::SUCCESS;
    }
}

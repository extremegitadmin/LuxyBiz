<?php

namespace Database\Seeders;

use App\Models\TourPackage;
use Illuminate\Database\Seeder;

/**
 * Adds demo seasons (Dec 2026 to Dec 2028) to every published package that has none yet, so dates can be booked and
 * the price changes with the season.
 *
 *   price per traveller = tier price + season price      (the season price is an extra on top of the tier price)
 *
 * Seasons it adds (extra as a percentage of the package's default price, rounded to the nearest 100):
 *   Peak     1 Jan  to 31 Mar    +15%
 *   Regular  1 Apr  to 31 May    +0%
 *   Monsoon  1 Jun  to 30 Sep    +0%
 *   Festive  1 Oct  to 31 Dec    +10%
 *
 * Safe to run again: packages that already have seasons are left alone, and nothing is deleted.
 * These are test values. Edit or replace them in Admin > Tour packages > Seasons.
 *
 *   php artisan db:seed --class=PackageSeasonSeeder
 */
class PackageSeasonSeeder extends Seeder
{
    /** @var array<string, array{0:string,1:string,2:int}> name => [start MM-DD, end MM-DD, extra percent] */
    private const SEASONS = [
        'Peak' => ['01-01', '03-31', 15],
        'Regular' => ['04-01', '05-31', 0],
        'Monsoon' => ['06-01', '09-30', 0],
        'Festive' => ['10-01', '12-31', 10],
    ];

    public function run(): void
    {
        $years = [2026, 2027, 2028];
        $added = 0;
        $skipped = 0;

        foreach (TourPackage::query()->where('status', 'published')->get() as $package) {
            if ($package->seasons()->exists()) {
                $skipped++;
                continue;
            }
            $base = (float) ($package->default_price ?? 0);
            foreach ($years as $year) {
                foreach (self::SEASONS as $name => [$from, $to, $percent]) {
                    if ($year === 2026 && $name !== 'Festive') {
                        continue;   // 2026 is almost over: only its last season is useful
                    }
                    $package->seasons()->create([
                        'name' => $name,
                        'start_date' => "$year-$from",
                        'end_date' => "$year-$to",
                        'price' => round($base * $percent / 100, -2),
                    ]);
                    $added++;
                }
            }
        }

        $this->command?->info("Seasons added: $added. Packages skipped because they already had seasons: $skipped.");
    }
}

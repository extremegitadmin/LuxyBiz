<?php

namespace Database\Seeders;

use App\Models\WellnessDuration;
use Illuminate\Database\Seeder;

class WellnessDurationSeeder extends Seeder
{
    public function run(): void
    {
        $durations = [
            ['duration_label' => '3 Days', 'name' => 'Short Reset', 'min_days' => 3, 'max_days' => 3, 'sort_order' => 1],
            ['duration_label' => '5 Days', 'name' => 'Gentle Unwind', 'min_days' => 5, 'max_days' => 5, 'sort_order' => 2],
            ['duration_label' => '7 Days', 'name' => 'Rest and Restore', 'min_days' => 7, 'max_days' => 7, 'sort_order' => 3],
            ['duration_label' => '10 Days', 'name' => 'Deeper Retreat', 'min_days' => 10, 'max_days' => 10, 'sort_order' => 4],
            ['duration_label' => '14+ Days', 'name' => 'Extended Stay', 'min_days' => 14, 'max_days' => null, 'sort_order' => 5],
        ];

        foreach ($durations as $duration) {
            WellnessDuration::updateOrCreate(
                ['duration_label' => $duration['duration_label']],
                array_merge($duration, ['is_active' => true])
            );
        }
    }
}
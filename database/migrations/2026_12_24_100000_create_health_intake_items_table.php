<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Health & intake master as a normal list (many entries), shown as the dropdown on the booking page.
 * The old single-text table (health_intake_master) is left untouched and is no longer used.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('health_intake_items')) {
            return;
        }

        Schema::create('health_intake_items', function (Blueprint $t) {
            $t->id();
            $t->string('name', 150)->unique();
            $t->unsignedSmallInteger('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        // Start with the options the booking page already had, so nothing disappears from the dropdown.
        $now = now();
        $rows = [];
        foreach ([
            'Wheelchair or mobility aid',
            'Difficulty walking long distances or climbing stairs',
            'Heart condition or high blood pressure',
            'Diabetes',
            'Severe allergies (food, medicine or insect)',
        ] as $i => $name) {
            $rows[] = ['name' => $name, 'sort_order' => ($i + 1) * 10, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now];
        }
        DB::table('health_intake_items')->insert($rows);
    }

    public function down(): void
    {
        Schema::dropIfExists('health_intake_items');
    }
};

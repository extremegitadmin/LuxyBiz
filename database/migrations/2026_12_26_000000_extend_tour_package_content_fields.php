<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tour_packages', function (Blueprint $t) {
            $t->json('good_to_know')->nullable();
            $t->text('treatment_note')->nullable();
            $t->boolean('is_senior_friendly')->default(false);
            $t->string('location', 400)->nullable()->change();
            $t->string('tagline', 500)->nullable()->change();
            $t->string('short_description', 1000)->nullable()->change();
        });
        Schema::table('tour_package_facts', fn (Blueprint $t) => $t->string('value', 400)->nullable()->change());
        foreach (['tour_tier_itineraries', 'tour_package_itineraries'] as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->string('title', 400)->change());
        }
        foreach (['tour_tier_inclusions', 'tour_package_inclusions'] as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->string('item', 400)->change());
        }
    }

    public function down(): void
    {
        // Longer columns are kept so that no saved text is cut off.
        Schema::table('tour_packages', fn (Blueprint $t) => $t->dropColumn(['good_to_know', 'treatment_note', 'is_senior_friendly']));
    }
};

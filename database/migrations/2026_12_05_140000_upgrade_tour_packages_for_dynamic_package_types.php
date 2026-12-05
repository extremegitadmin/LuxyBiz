<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('tours', 'package_type')) {
            Schema::table('tours', function (Blueprint $table) {
                $table->string('package_type', 20)->default('travel')->after('tour_category_id')->index();
            });
        }

        Schema::table('tour_packages', function (Blueprint $table) {
            if (! Schema::hasColumn('tour_packages', 'package_type')) {
                $table->string('package_type', 20)->default('travel')->after('name')->index();
            }
            if (! Schema::hasColumn('tour_packages', 'travel_tier')) {
                $table->string('travel_tier', 20)->nullable()->after('package_type');
            }
            if (! Schema::hasColumn('tour_packages', 'wellness_duration')) {
                $table->string('wellness_duration', 20)->nullable()->after('travel_tier');
            }
            if (! Schema::hasColumn('tour_packages', 'duration_label')) {
                $table->string('duration_label', 50)->nullable()->after('wellness_duration');
            }
            if (! Schema::hasColumn('tour_packages', 'override_itinerary')) {
                $table->boolean('override_itinerary')->default(false)->after('exclusions');
            }
            if (! Schema::hasColumn('tour_packages', 'override_inclusions')) {
                $table->boolean('override_inclusions')->default(false)->after('override_itinerary');
            }
            if (! Schema::hasColumn('tour_packages', 'override_exclusions')) {
                $table->boolean('override_exclusions')->default(false)->after('override_inclusions');
            }
        });

        if (! Schema::hasTable('tour_package_seasons')) {
            Schema::create('tour_package_seasons', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tour_package_id')->constrained('tour_packages')->cascadeOnDelete();
                $table->string('season_name', 100);
                $table->date('start_date');
                $table->date('end_date');
                $table->decimal('price', 12, 2);
                $table->timestamps();
                $table->index(['tour_package_id', 'start_date', 'end_date'], 'tps_package_dates_idx');
            });
        }
    }

    public function down(): void
    {
        // Intentionally non-destructive: existing tour/package data must not be dropped.
        // Roll back manually only after exporting and verifying the affected data.
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Client: dates come from the package's seasons, with no departures. A booking can therefore have no tour and no departure,
 * and the 5-day booking cut-off can be set per package and per season.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $t) {
            $t->unsignedBigInteger('tour_id')->nullable()->change();
        });
        Schema::table('tour_packages', function (Blueprint $t) {
            $t->unsignedSmallInteger('booking_cutoff_days')->nullable();   // empty = the default (config booking.cutoff_days)
        });
        Schema::table('tour_package_seasons', function (Blueprint $t) {
            $t->unsignedSmallInteger('booking_cutoff_days')->nullable();   // empty = the package's, then the default (e.g. 40 for peak season)
        });
    }

    public function down(): void
    {
        Schema::table('tour_package_seasons', fn (Blueprint $t) => $t->dropColumn('booking_cutoff_days'));
        Schema::table('tour_packages', fn (Blueprint $t) => $t->dropColumn('booking_cutoff_days'));
    }
};

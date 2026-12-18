<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $t) {
            $t->unsignedBigInteger('tour_package_tier_id')->nullable()->after('tour_package_id');
            $t->string('booking_type', 10)->nullable()->after('package_tier');          // single | couple | family | group
            $t->decimal('group_discount_percent', 5, 2)->nullable()->after('booking_type');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', fn (Blueprint $t) => $t->dropColumn(['tour_package_tier_id', 'booking_type', 'group_discount_percent']));
    }
};

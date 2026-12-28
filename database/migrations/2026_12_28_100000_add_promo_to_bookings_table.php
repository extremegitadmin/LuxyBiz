<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            if (! Schema::hasColumn('bookings', 'promo_code')) {
                $table->string('promo_code', 40)->nullable();
            }
            if (! Schema::hasColumn('bookings', 'promo_discount')) {
                $table->decimal('promo_discount', 12, 2)->default(0);   // in the booking's currency, taken off before GST
            }
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            foreach (['promo_code', 'promo_discount'] as $c) {
                if (Schema::hasColumn('bookings', $c)) {
                    $table->dropColumn($c);
                }
            }
        });
    }
};

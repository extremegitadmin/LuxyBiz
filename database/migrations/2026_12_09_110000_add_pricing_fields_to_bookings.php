<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Client: a booking must keep travel start and end dates, tier, room mode, adults and children with ages, the seasonal price,
 * the GST rate applied, the currency paid and the payment id. (bookings.currency is the currency paid; tour_date and
 * booking_date already exist.)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->unsignedBigInteger('tour_package_id')->nullable()->after('tour_departure_id')->index();
            $table->string('package_tier', 60)->nullable();            // Silver / Gold / Platinum, or the package name
            $table->date('travel_start_date')->nullable()->index();
            $table->date('travel_end_date')->nullable();
            $table->string('room_mode', 10)->nullable();               // shared | private
            $table->unsignedSmallInteger('adults_count')->nullable();
            $table->unsignedSmallInteger('children_count')->default(0);
            $table->json('children_ages')->nullable();
            $table->string('season_name', 100)->nullable();
            $table->decimal('first_adult_price_inr', 12, 2)->nullable(); // the seasonal price of the 1st adult, INR
            $table->decimal('price_inr', 12, 2)->nullable();             // subtotal before GST, INR
            $table->decimal('gst_rate', 5, 2)->nullable();               // percent valid on the travel start date
            $table->decimal('gst_amount', 12, 2)->default(0);            // in the booking currency
            $table->decimal('exchange_rate', 18, 8)->nullable();         // 1 INR in the booking currency when it was priced
            $table->date('exchange_rate_date')->nullable();
            $table->json('price_breakdown')->nullable();                 // exactly what the customer was shown
            $table->string('gateway_payment_id', 120)->nullable()->index(); // the provider's id of the successful payment
        });

        Schema::table('booking_travelers', function (Blueprint $table) {
            $table->string('type', 10)->default('adult');               // adult | child
            $table->unsignedTinyInteger('age')->nullable();             // children: age at booking
        });
    }

    public function down(): void
    {
        Schema::table('booking_travelers', fn (Blueprint $t) => $t->dropColumn(['type', 'age']));
        Schema::table('bookings', fn (Blueprint $t) => $t->dropColumn([
            'tour_package_id', 'package_tier', 'travel_start_date', 'travel_end_date', 'room_mode', 'adults_count', 'children_count',
            'children_ages', 'season_name', 'first_adult_price_inr', 'price_inr', 'gst_rate', 'gst_amount', 'exchange_rate',
            'exchange_rate_date', 'price_breakdown', 'gateway_payment_id',
        ]));
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Individual (per traveler) cancellation.
 *  - booking_travelers: each traveler's own package price, and whether the traveler is still travelling.
 *  - cancellation_requests: scope 'booking' (whole booking) or 'travelers' (selected travelers), and the optional single-room charge.
 *  - cancellation_request_travelers: which travelers a request is about, with the price used for the refund.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('booking_travelers', function (Blueprint $table) {
            $table->decimal('price', 10, 2)->nullable();                  // this traveler's package price (insurance not included)
            $table->string('status', 12)->default('active')->index();     // active | cancelled
            $table->timestamp('cancelled_at')->nullable();
            $table->unsignedBigInteger('cancellation_request_id')->nullable()->index();
        });

        Schema::table('cancellation_requests', function (Blueprint $table) {
            $table->string('scope', 10)->default('booking');              // booking | travelers
            $table->decimal('single_supplement', 10, 2)->default(0);      // optional charge to the remaining guest (twin became single)
            $table->boolean('single_room_flag')->default(false);          // flag the booking for a single-room price adjustment when approved
            $table->timestamp('requested_at')->nullable();                // exact moment of the request: refund tiers are measured in hours
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->boolean('single_room_adjustment')->default(false)->index();   // a guest was left alone in a shared room: price needs adjusting
            $table->timestamp('single_room_flagged_at')->nullable();
            $table->timestamp('single_room_settled_at')->nullable();
            $table->string('single_room_note', 255)->nullable();
        });

        Schema::create('cancellation_request_travelers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cancellation_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('booking_traveler_id')->constrained()->cascadeOnDelete();
            $table->decimal('price', 10, 2)->default(0);
            $table->timestamps();
            $table->unique(['cancellation_request_id', 'booking_traveler_id'], 'crt_unique');
        });

        // Existing bookings: every traveler paid an equal share of the package subtotal.
        DB::statement('UPDATE cancellation_requests SET requested_at = created_at WHERE requested_at IS NULL');
        DB::statement('UPDATE booking_travelers SET price = (SELECT ROUND(bookings.subtotal / bookings.travelers_count, 2) FROM bookings WHERE bookings.id = booking_travelers.booking_id AND bookings.travelers_count > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('cancellation_request_travelers');
        Schema::table('bookings', fn (Blueprint $t) => $t->dropColumn(['single_room_adjustment', 'single_room_flagged_at', 'single_room_settled_at', 'single_room_note']));
        Schema::table('cancellation_requests', fn (Blueprint $t) => $t->dropColumn(['scope', 'single_supplement', 'single_room_flag', 'requested_at']));
        Schema::table('booking_travelers', fn (Blueprint $t) => $t->dropColumn(['price', 'status', 'cancelled_at', 'cancellation_request_id']));
    }
};

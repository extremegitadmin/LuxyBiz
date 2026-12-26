<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The Health & intake entries a customer ticked on the booking page (from the Health & intake master).
 * The name is copied too, so the booking still reads correctly if the master entry is renamed or deleted later.
 * This is restricted data: it is shown only on the restricted Health and intake page of a booking.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_health_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('health_intake_item_id')->nullable()->constrained('health_intake_items')->nullOnDelete();
            $table->string('name', 150);
            $table->timestamps();

            $table->index('booking_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_health_items');
    }
};

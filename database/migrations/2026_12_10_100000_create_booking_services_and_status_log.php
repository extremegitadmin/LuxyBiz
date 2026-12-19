<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Each arrangement of a booking (a hotel, a taxi, a houseboat, an Ayurveda programme) is confirmed on its own.
        Schema::create('booking_services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20);                       // hotel | taxi | houseboat | ayurveda | other
            $table->string('name', 160);                      // e.g. "Munnar resort, 3 nights"
            $table->unsignedBigInteger('supplier_id')->nullable()->index();   // set when the Supplier module exists
            $table->string('status', 16)->default('pending')->index();        // pending | confirmed | unavailable
            $table->string('confirmation_ref', 120)->nullable();              // the supplier's own confirmation number
            $table->string('note', 500)->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Every status change of a booking: who, when, from what, to what, and whether the customer was emailed.
        Schema::create('booking_status_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->string('from_status', 24)->nullable();
            $table->string('to_status', 24);
            $table->string('source', 12)->default('staff');   // staff | auto | cancellation | payment
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('note', 500)->nullable();
            $table->timestamp('customer_notified_at')->nullable();
            $table->string('notify_error', 255)->nullable();
            $table->timestamps();
            $table->index(['booking_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_status_logs');
        Schema::dropIfExists('booking_services');
    }
};

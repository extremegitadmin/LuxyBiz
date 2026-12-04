<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** GST master: one row per rate and period. Periods must never overlap (checked in GstRateService). */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('gst_rates', function (Blueprint $table) {
            $table->id();
            $table->decimal('rate', 5, 2);                         // percent, e.g. 5.00
            $table->date('valid_from')->index();
            $table->date('valid_to')->nullable()->index();         // null = until changed
            $table->string('note', 255)->nullable();               // e.g. government notification number
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Client default: 5% GST, open-ended. Change or close it from Admin, GST rates.
        DB::table('gst_rates')->insert([
            'rate' => 5, 'valid_from' => '2026-01-01', 'valid_to' => null,
            'note' => 'Default rate', 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('gst_rates');
    }
};

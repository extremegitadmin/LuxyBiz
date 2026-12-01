<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Room type master: the room types that drive pricing and the checkout room breakdown. */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('room_types', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();                 // single, twin ... never changes once created
            $table->string('name', 80);                            // shown to customers, e.g. "Twin-Sharing Room"
            $table->unsignedTinyInteger('adults')->default(1);     // adults the room holds: 1 or 2
            $table->string('second_adult_mode', 10)->nullable();   // percent | flat (only for 2-adult rooms)
            $table->decimal('second_adult_value', 10, 2)->nullable(); // % of the 1st adult price, or a flat amount
            $table->unsignedTinyInteger('free_children')->default(1);  // children under 12 free per room
            $table->decimal('extra_child_fee', 10, 2)->nullable(); // optional "extra child / extra bed" fee
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->boolean('is_system')->default(false);          // the two base rooms cannot be deleted
            $table->timestamps();
        });

        $now = now();
        DB::table('room_types')->insert([
            ['code' => 'single', 'name' => 'Single Room', 'adults' => 1, 'second_adult_mode' => null, 'second_adult_value' => null,
             'free_children' => 1, 'extra_child_fee' => null, 'sort_order' => 1, 'is_active' => true, 'is_system' => true,
             'created_at' => $now, 'updated_at' => $now],
            ['code' => 'twin', 'name' => 'Twin-Sharing Room', 'adults' => 2, 'second_adult_mode' => 'percent', 'second_adult_value' => 50,
             'free_children' => 1, 'extra_child_fee' => null, 'sort_order' => 2, 'is_active' => true, 'is_system' => true,
             'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('room_types');
    }
};

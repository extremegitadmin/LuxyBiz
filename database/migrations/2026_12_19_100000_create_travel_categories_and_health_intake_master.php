<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Travel categories master: Single, Couple, Family, Group, each with how many members it includes.
        Schema::create('travel_categories', function (Blueprint $t) {
            $t->id();
            $t->string('name', 80)->unique();
            $t->unsignedSmallInteger('members_included');
            $t->timestamps();
        });
        $now = now();
        DB::table('travel_categories')->insert([
            ['name' => 'Single', 'members_included' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Couple', 'members_included' => 2, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Family', 'members_included' => 4, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Group', 'members_included' => 6, 'created_at' => $now, 'updated_at' => $now],
        ]);

        // Health & intake master: one text area (the text the customer sees when asked for health and intake details). One row.
        Schema::create('health_intake_master', function (Blueprint $t) {
            $t->id();
            $t->text('content')->nullable();
            $t->timestamps();
        });
        DB::table('health_intake_master')->insert(['content' => null, 'created_at' => $now, 'updated_at' => $now]);
    }

    public function down(): void
    {
        Schema::dropIfExists('health_intake_master');
        Schema::dropIfExists('travel_categories');
    }
};

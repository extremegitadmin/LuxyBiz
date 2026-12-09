<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Overview key facts: Starts and ends, Best months, Pace, Where you stay, Travelling as...
        Schema::create('tour_package_facts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tour_package_id')->constrained()->cascadeOnDelete();
            $t->string('label');
            $t->string('value')->nullable();
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tour_package_facts');
    }
};

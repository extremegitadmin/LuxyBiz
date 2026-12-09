<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Seasons belong to the package (not to a tier).
        // price = amount ADDED on top of every tier price for dates in the range.
        Schema::create('tour_package_seasons', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tour_package_id')->constrained()->cascadeOnDelete();
            $t->string('name')->nullable();
            $t->date('start_date');
            $t->date('end_date');
            $t->decimal('price', 10, 2)->default(0);
            $t->timestamps();

            $t->index(['tour_package_id', 'start_date', 'end_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tour_package_seasons');
    }
};

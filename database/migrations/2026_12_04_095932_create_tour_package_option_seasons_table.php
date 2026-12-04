<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tour_package_option_seasons', function (Blueprint $table) {
            $table->id();

            $table->foreignId('tour_package_option_id')
                ->constrained('tour_package_options')
                ->cascadeOnDelete();

            $table->string('season_name');
            $table->date('start_date');
            $table->date('end_date');
            $table->decimal('price_inr', 12, 2);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tour_package_option_seasons');
    }
};
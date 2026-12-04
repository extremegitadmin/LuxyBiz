<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tour_package_option_days', function (Blueprint $table) {
            $table->id();

            $table->foreignId('tour_package_option_id')
                ->constrained('tour_package_options')
                ->cascadeOnDelete();

            $table->unsignedInteger('day_number');
            $table->string('title');
            $table->longText('description')->nullable();
            $table->longText('activities')->nullable();
            $table->string('meals')->nullable();
            $table->string('stay')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tour_package_option_days');
    }
};
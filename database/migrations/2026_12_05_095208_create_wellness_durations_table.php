<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wellness_durations', function (Blueprint $table) {
            $table->id();
            $table->string('duration_label', 50);
            $table->string('name', 100);
            $table->unsignedInteger('min_days');
            $table->unsignedInteger('max_days')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique('duration_label');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wellness_durations');
    }
};

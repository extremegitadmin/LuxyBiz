<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tour_package_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tour_id')->constrained('tours')->cascadeOnDelete();

            $table->string('package_type', 20);
            $table->string('package_name', 100);
            $table->string('duration_label', 50)->nullable();

            $table->decimal('price_inr', 12, 2)->default(0);
            $table->longText('description')->nullable();
            $table->longText('highlights')->nullable();
            $table->longText('inclusions')->nullable();
            $table->longText('exclusions')->nullable();

            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tour_package_options');
    }
};
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Common data shared by all tiers of a package
        Schema::create('tour_packages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tour_category_id')->constrained()->cascadeOnDelete();
            $t->foreignId('tour_subcategory_id')->constrained()->cascadeOnDelete();
            $t->string('title');
            $t->string('slug')->unique();
            $t->string('location')->nullable();
            $t->unsignedSmallInteger('days')->default(1);
            $t->unsignedSmallInteger('nights')->default(0);
            $t->string('short_description', 500)->nullable();
            $t->longText('overview')->nullable();
            $t->longText('personal_information')->nullable();
            $t->boolean('status')->default(true);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tour_packages');
    }
};

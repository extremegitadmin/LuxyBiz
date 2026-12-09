<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tour_tier_inclusions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tour_package_tier_id')->constrained()->cascadeOnDelete();
            $t->enum('type', ['included', 'excluded']);
            $t->string('item');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tour_tier_inclusions');
    }
};

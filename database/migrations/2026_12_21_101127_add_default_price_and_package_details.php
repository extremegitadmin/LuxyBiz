<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tour_packages', function (Blueprint $table) {
            $table->decimal('default_price', 10, 2)->default(0)->after('nights');
        });

        // Existing packages start with their lowest tier price
        DB::statement('UPDATE tour_packages p SET default_price = COALESCE(
            (SELECT MIN(price) FROM tour_package_tiers t WHERE t.tour_package_id = p.id), 0)');

        Schema::create('tour_package_itineraries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tour_package_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('day_number');
            $table->string('title');
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('tour_package_inclusions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tour_package_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ['included', 'excluded']);
            $table->string('item');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tour_package_inclusions');
        Schema::dropIfExists('tour_package_itineraries');

        Schema::table('tour_packages', function (Blueprint $table) {
            $table->dropColumn('default_price');
        });
    }
};
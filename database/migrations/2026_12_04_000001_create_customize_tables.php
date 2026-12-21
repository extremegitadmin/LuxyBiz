<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A package is one card on the website: "Fort Kochi" / category "Coast" / short description.
        Schema::create('customize_packages', function (Blueprint $table) {
            $table->id();
            $table->string('name', 190)->nullable();
            $table->string('slug', 60)->unique();
            $table->string('category', 190)->index();       // Coast, Highlands, Nature ...
            $table->text('description')->nullable();
            $table->string('image', 190)->nullable();           // optional card photo (public disk)
            $table->boolean('is_active')->default(true);   // false = hidden from the website
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::table((new CustomizePackage)->getTable(), function (Blueprint $table) {
            $table->unsignedBigInteger('tour_category_id')->nullable()->index()->after('slug');
            $table->unsignedBigInteger('tour_package_id')->nullable()->index()->after('tour_category_id');
        });

        // The tick-box rows in the popup: "Jew Town $5", "Fort Kochi Beach $0" ...
        Schema::create('customize_places', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customize_package_id')->constrained('customize_packages')->cascadeOnDelete();
            $table->string('name', 190);
            $table->string('description', 190)->nullable(); // optional one-line note
            $table->decimal('price', 10, 2)->default(0);    // 0 is allowed (free places)
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });        
    }

    public function down(): void
    {
        Schema::table((new CustomizePackage)->getTable(), function (Blueprint $table) {
            $table->dropColumn(['tour_category_id', 'tour_package_id']);
        });
    }
};

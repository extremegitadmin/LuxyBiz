<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tour_categories', function (Blueprint $table) {
            if (!Schema::hasColumn('tour_categories', 'parent_id')) {
                $table->unsignedBigInteger('parent_id')->nullable();
            }

            if (!Schema::hasColumn('tour_categories', 'category_type')) {
                $table->string('category_type', 20)->default('travel');
            }
        });
    }

    public function down(): void
    {
        Schema::table('tour_categories', function (Blueprint $table) {
            if (Schema::hasColumn('tour_categories', 'parent_id')) {
                $table->dropColumn('parent_id');
            }

            if (Schema::hasColumn('tour_categories', 'category_type')) {
                $table->dropColumn('category_type');
            }
        });
    }
};
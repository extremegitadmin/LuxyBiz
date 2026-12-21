<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customize_packages', function (Blueprint $table) {
            $table->unsignedBigInteger('tour_category_id')->nullable()->index()->after('slug');
            $table->unsignedBigInteger('tour_package_id')->nullable()->index()->after('tour_category_id');
        });
    }

    public function down(): void
    {
        Schema::table('customize_packages', function (Blueprint $table) {
            $table->dropColumn(['tour_category_id', 'tour_package_id']);
        });
    }
};
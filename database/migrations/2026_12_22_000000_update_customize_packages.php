<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customize_packages', function (Blueprint $table) {
            // Old columns, no longer filled.
            $table->string('name', 160)->nullable()->change();
            $table->string('slug', 255)->nullable()->change();
            $table->string('category', 255)->nullable()->change();

            // One entry per tour package.
            $table->unique('tour_package_id');
        });
    }
};

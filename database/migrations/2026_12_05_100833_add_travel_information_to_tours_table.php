<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tours', function (Blueprint $table) {
            $table->string('starts_ends', 150)->nullable();
            $table->string('best_months', 150)->nullable();
            $table->string('pace', 150)->nullable();
            $table->string('accommodation', 255)->nullable();
            $table->string('travelling_as', 255)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('tours', function (Blueprint $table) {
            $table->dropColumn([
                'starts_ends',
                'best_months',
                'pace',
                'accommodation',
                'travelling_as',
            ]);
        });
    }
};

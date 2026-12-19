<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tour_packages', function (Blueprint $table) {
            $table->foreignId('objective_id')
                ->nullable()
                ->after('tour_subcategory_id')
                ->constrained('objectives')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('tour_packages', function (Blueprint $table) {
            $table->dropForeign(['objective_id']);
            $table->dropColumn('objective_id');
        });
    }
};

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
            $table->string('status', 20)->default('draft')->change();
        });

        DB::table('tour_packages')
            ->where('status', '1')
            ->update(['status' => 'published']);

        DB::table('tour_packages')
            ->where('status', '0')
            ->update(['status' => 'draft']);
    }

    public function down(): void
    {
        DB::table('tour_packages')
            ->where('status', 'published')
            ->update(['status' => '1']);

        DB::table('tour_packages')
            ->where('status', 'draft')
            ->update(['status' => '0']);

        Schema::table('tour_packages', function (Blueprint $table) {
            $table->boolean('status')->default(false)->change();
        });
    }
};

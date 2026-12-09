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
            $table->string('tour_code', 30)->nullable()->unique()->after('title');
        });

        // Give existing packages a stable code based on their primary key.
        DB::table('tour_packages')->whereNull('tour_code')->orderBy('id')->get(['id'])->each(function ($package) {
            DB::table('tour_packages')->where('id', $package->id)->update([
                'tour_code' => 'TR-' . str_pad((string) $package->id, 6, '0', STR_PAD_LEFT),
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('tour_packages', function (Blueprint $table) {
            $table->dropUnique(['tour_code']);
            $table->dropColumn('tour_code');
        });
    }
};

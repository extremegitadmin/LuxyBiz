<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tour_package_tiers', function (Blueprint $t) {
            $t->text('description')->nullable()->after('name');   // short text on the tier card
            $t->json('highlights')->nullable()->after('description'); // 3 bullet points on the tier card
        });
    }

    public function down(): void
    {
        Schema::table('tour_package_tiers', function (Blueprint $t) {
            $t->dropColumn(['description', 'highlights']);
        });
    }
};

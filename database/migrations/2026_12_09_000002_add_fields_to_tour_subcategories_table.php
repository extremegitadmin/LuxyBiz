<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // tour_category_id, name, slug and status already exist (create_tour_subcategories_table)
        Schema::table('tour_subcategories', function (Blueprint $t) {
            $t->string('image')->nullable()->after('slug');                 // optional
            $t->unsignedInteger('sort_order')->default(0)->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('tour_subcategories', function (Blueprint $t) {
            $t->dropColumn(['image', 'sort_order']);
        });
    }
};

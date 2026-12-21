<?php

use App\Models\CustomizePackage;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tour_packages', function (Blueprint $t) {
            $t->string('cover_image')->nullable()->after('slug');      // card image on the listing page
            $t->string('tagline')->nullable()->after('short_description'); // headline above the overview text
            $t->boolean('is_featured')->default(false)->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('tour_packages', function (Blueprint $t) {
            $t->dropColumn(['cover_image', 'tagline', 'is_featured']);
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $missing = fn (string $column) => ! Schema::hasColumn('cms_testimonials', $column);
        $addedStatus = $missing('status');

        Schema::table('cms_testimonials', function (Blueprint $table) use ($missing) {
            if ($missing('tour_package_id')) {
                $table->foreignId('tour_package_id')->nullable()->constrained('tour_packages')->nullOnDelete();
            }
            // Columns the admin form already saves but the first migration did not create.
            if ($missing('status')) {
                $table->string('status', 20)->default('draft');
            }
            if ($missing('published_at')) {
                $table->timestamp('published_at')->nullable();
            }
            if ($missing('source')) {
                $table->string('source')->nullable();
            }
            if ($missing('source_url')) {
                $table->string('source_url')->nullable();
            }
        });

        if ($addedStatus && Schema::hasColumn('cms_testimonials', 'is_published')) {
            DB::table('cms_testimonials')->where('is_published', true)->update(['status' => 'published']);
        }
    }

    public function down(): void
    {
        Schema::table('cms_testimonials', function (Blueprint $table) {
            $table->dropConstrainedForeignId('tour_package_id');
        });
    }
};

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TourCategory extends Model
{
    use HasFactory;

    protected $table = 'tour_categories';

    protected $fillable = [
        'name',
        'slug',
        'status',
        'sort_order',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }
    public function up(): void
    {
        Schema::table('tour_categories', function (Blueprint $table) {
            $table->text('description')->nullable()->after('name');
        });
    }

    public function down(): void
    {
        Schema::table('tour_categories', function (Blueprint $table) {
            $table->dropColumn('description');
        });
    }
    public function tours(): HasMany
    {
        return $this->hasMany(Tour::class, 'tour_category_id');
    }
    public function parent()
    {
        return $this->belongsTo(TourCategory::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(TourCategory::class, 'parent_id');
    }

// public function tours()
// {
//     return $this->hasMany(Tour::class, 'tour_category_id');
// }
}

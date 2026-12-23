<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CustomizePackage extends Model
{
    protected $fillable = ['tour_category_id', 'tour_package_id', 'name', 'slug', 'category', 'description', 'image', 'is_active', 'sort_order'];

    /** Shown as suggestions in the category box. Any other text is accepted too. */
    public const SUGGESTED_CATEGORIES = ['Coast', 'Highlands', 'Nature', 'Backwaters', 'Heritage', 'Wellness'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function tourPackage(): BelongsTo
    {
        return $this->belongsTo(TourPackage::class, 'tour_package_id');
    }

    public function places(): HasMany
    {
        return $this->hasMany(CustomizePlace::class, 'customize_package_id')->orderBy('sort_order')->orderBy('id');
    }

    /** Same rows without ordering. Used for counts and min/max prices (aggregates must not carry an ORDER BY). */
    public function placeRows(): HasMany
    {
        return $this->hasMany(CustomizePlace::class, 'customize_package_id');
    }

    public function activePlaces(): HasMany
    {
        return $this->places()->where('is_active', true);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /** Public URL of the card photo (needs `php artisan storage:link`). */
    protected function imageUrl(): Attribute
    {
        return Attribute::get(fn () => $this->image ? Storage::disk('public')->url($this->image) : null);
    }

    public static function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'package';
        $slug = $base;
        $i = 2;
        while (static::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }

    public static function currencySymbol(): string
    {
        $code = "₹";

        return $code;
    }

    /** 6 -> "$6", 5.5 -> "$5.50", 0 -> "$0" (or "Free" when $zeroAsFree). */
    public static function money(float|int|string|null $amount, bool $zeroAsFree = false): string
    {
        $amount = (float) $amount;
        if ($zeroAsFree && $amount == 0.0) {
            return 'Free';
        }

        return static::currencySymbol() . number_format($amount, $amount == floor($amount) ? 0 : 2);
    }
}
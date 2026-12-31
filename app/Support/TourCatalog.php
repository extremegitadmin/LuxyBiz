<?php

namespace App\Support;

use App\Models\TourCategory;
use App\Models\TourExchangeRate;
use App\Models\TourPackage;
use App\Models\TourSubcategory;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/** Turns the admin's tour data into the shape the website's JavaScript already renders. */
class TourCatalog
{
    private const FALLBACK = 'frontend/assets/images/highlands-preview.webp';

    /** Which page layout a category uses: travel, wellness or combo. */
    public static function type(?TourCategory $category): string
    {
        $key = Str::slug(($category->slug ?? '').' '.($category->name ?? ''));
        $wellness = Str::contains($key, ['wellness', 'ayurveda']);

        if (Str::contains($key, 'combo') || ($wellness && Str::contains($key, 'travel'))) {
            return 'combo';
        }

        return $wellness ? 'wellness' : 'travel';
    }

    public static function listingUrl(TourCategory $category): string
    {
        return route('packages.category', $category->slug);
    }

    /** Tiers shown on the website: travel packages only, three at most (the design has three cards). */
    public static function tiers(TourPackage $p): Collection
    {
        $show = self::type($p->category) === 'travel' && ($p->usesTiers() || $p->itineraries->isEmpty());

        return $show ? $p->tiers->take(3)->values() : collect();
    }

    public static function url(TourPackage $p): string
    {
        $route = self::tiers($p)->isNotEmpty() ? 'packages.tiers' : 'packages.show';

        return route($route, [$p->category->slug, $p->slug]);
    }

    public static function image(?string $path): string
    {
        return asset($path ?: self::FALLBACK);
    }

    /** Published packages of active categories, featured first. */
    public static function packages(): Collection
    {
        return once(fn () => TourPackage::with([
                'category', 'subcategory', 'objective', 'images', 'facts', 'seasons', 'itineraries', 'inclusions', 'exclusions',
                'tiers.itineraries', 'tiers.inclusions', 'tiers.exclusions',
            ])
            ->where('status', 'published')
            ->whereHas('category', fn ($q) => $q->where('status', true))
            ->whereHas('subcategory', fn ($q) => $q->where('status', true))
            ->orderByDesc('is_featured')->latest('id')
            ->get());
    }

    public static function featured(string $type, int $limit = 6): Collection
    {
        return self::packages()
            ->filter(fn ($p) => $p->is_featured && self::type($p->category) === $type)
            ->take($limit);
    }

    /** Up to $limit active subcategories of travel categories, for the home page. */
    public static function travelSubcategories(int $limit = 3): Collection
    {
        return TourSubcategory::active()->ordered()->with('category')
            ->whereHas('category', fn ($q) => $q->where('status', true))
            ->get()
            ->filter(fn ($s) => self::type($s->category) === 'travel')
            ->take($limit);
    }

    public static function data(): array
    {
        $rate = TourExchangeRate::rateFor('USD');

        $listing = [];
        foreach (TourCategory::active()->ordered()->get() as $category) {
            $listing[self::type($category)] ??= $category->slug;
        }

        return [
            'base' => url('/'),
            'listing' => (object) $listing,
            'usdInr' => $rate ? round(1 / $rate, 4) : 88,
            'packages' => self::packages()->map(fn ($p) => self::package($p))->values()->all(),
        ];
    }

    private static function paragraphs(?string $text): array
    {
        $parts = preg_split('/<\/p>|<br\s*\/?>|\R+/i', (string) $text);

        return array_values(array_filter(array_map(
            fn ($part) => trim(html_entity_decode(strip_tags($part), ENT_QUOTES | ENT_HTML5)),
            $parts
        )));
    }

    private static function days(Collection $rows, ?int $limit = null): array
    {
        return $rows->filter(fn ($d) => ! $limit || $d->day_number <= $limit)->map(fn ($d) => ['t' => $d->title, 's' => (string) $d->description])->values()->all();
    }

    private static function package(TourPackage $p): array
    {
        $type = self::type($p->category);
        // Wellness rows are treatments, not days, so they are not limited.
        $limit = $type === 'wellness' ? null : (int) $p->days;
        $tiers = self::tiers($p)->map(fn ($t, $i) => [
            'key' => ['silver', 'gold', 'platinum'][$i],
            'name' => $t->name,
            'slug' => Str::slug($t->name),
            'inr' => (float) $t->price,
            'description' => (string) $t->description,
            'highlights' => array_values($t->highlights ?? []),
            'days' => self::days($t->itineraries, $limit),
            'include' => $t->inclusions->pluck('item')->all(),
            'exclude' => $t->exclusions->pluck('item')->all(),
        ])->all();

        $card = $p->cover_image ?: optional($p->images->first())->image_path;
        $hero = optional($p->images->first())->image_path ?: $p->cover_image;
        $facts = $p->facts->filter(fn ($f) => filled($f->value))->values()->map(fn ($f) => [$f->label, (string) $f->value])->values()->all();

        return [
            'slug' => $p->slug,
            'type' => $type,
            'category' => $p->category->slug,
            'name' => $p->title,
            'dest' => $p->location ?: 'Kerala',
            'region' => $p->subcategory->name ?? $p->category->name,
            'badge' => $p->subcategory->name ?? $p->category->name,
            'cats' => $p->subcategory->slug ?? $p->category->slug,
            'focus' => $p->objective->name ?? ($p->subcategory->name ?? $p->category->name),
            'nights' => (int) $p->nights,
            'days_count' => (int) $p->days,
            'priceInr' => $tiers ? $tiers[0]['inr'] : $p->effectiveDefaultPrice(),
            'senior' => (bool) $p->is_senior_friendly,
            'treatmentNote' => (string) $p->treatment_note,
            'seasons' => $p->seasons->map(fn ($s) => [
                'start' => $s->start_date->toDateString(), 'end' => $s->end_date->toDateString(), 'price' => (float) $s->price,
            ])->values()->all(),
            'tiered' => (bool) $tiers,
            'short' => (string) $p->short_description,
            'card' => self::image($card),
            'hero' => self::image($hero),
            'heroAlt' => $p->title,
            'lead' => $p->tagline ?: (string) $p->short_description,
            'overview' => self::paragraphs($p->overview),
            'facts' => $facts,
            'gallery' => $p->images->take(3)->map(fn ($i) => ['src' => self::image($i->image_path), 'alt' => $p->title, 'cap' => $p->title])->values()->all(),
            'days' => $tiers ? $tiers[0]['days'] : self::days($p->itineraries, $limit),
            'include' => $tiers ? $tiers[0]['include'] : $p->inclusions->pluck('item')->all(),
            'exclude' => $tiers ? $tiers[0]['exclude'] : $p->exclusions->pluck('item')->all(),
            'know' => array_slice($p->good_to_know === null
                ? array_map(fn ($text) => ['Before you travel', $text], self::paragraphs($p->personal_information))
                : array_map(fn ($r) => [(string) ($r['title'] ?? ''), (string) ($r['text'] ?? '')], $p->good_to_know), 0, 3),
            'tiers' => $tiers,
        ];
    }
}

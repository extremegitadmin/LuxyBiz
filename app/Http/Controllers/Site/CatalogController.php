<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\TourPackage;
use App\Services\Currency\ExchangeRateService;

/** Hands the admin's published packages to the website in the shape luxy-catalog.js uses. */
class CatalogController extends Controller
{
    public function __invoke(ExchangeRateService $rates)
    {
        try {
            $usd = (float) $rates->rateFor('USD')['rate']; // INR -> USD
        } catch (\Throwable) {
            $usd = 1 / 85;
        }
        $price = fn ($inr) => ['inr' => (float) $inr, 'usd' => round($inr * $usd)];

        $list = TourPackage::with(['category', 'images', 'facts', 'tiers', 'itineraries', 'inclusions', 'exclusions'])
            ->where('status', 'published')->orderByDesc('is_featured')->orderBy('id')->get()
            ->map(function (TourPackage $p) use ($price) {
                $tiers = $p->tiers->mapWithKeys(fn ($t) => [strtolower(strtok($t->name, ' ')) => $price($t->price)])->all();
                $first = $p->tiers->first();
                $days = $p->itineraries;
                $inc = $p->inclusions->pluck('item');
                $exc = $p->exclusions->pluck('item');
                if ($first && $p->usesTiers()) {
                    $days = \DB::table('tour_tier_itineraries')->where('tour_package_tier_id', $first->id)->orderBy('day_number')->get();
                    $items = \DB::table('tour_tier_inclusions')->where('tour_package_tier_id', $first->id)->get();
                    $inc = $items->where('type', 'included')->pluck('item');
                    $exc = $items->where('type', 'excluded')->pluck('item');
                }
                $base = $price($p->startingPrice() ?? 0);
                $tiers += ['silver' => $base];
                $img = $p->cover_url ?? asset('frontend/assets/images/backwaters-preview.jpeg');

                return [
                    'slug' => $p->slug, 'name' => $p->title, 'dest' => (string) $p->location,
                    'region' => (string) $p->tagline ?: 'Highlands', 'cats' => strtolower((string) $p->tagline),
                    'nights' => (int) $p->nights, 'usd' => $base['usd'], 'inr' => $base['inr'], 'tiers' => $tiers,
                    'short' => (string) $p->short_description, 'card' => $img, 'hero' => $img, 'heroAlt' => $p->title,
                    'lead' => (string) $p->short_description,
                    'overview' => array_values(array_filter(preg_split('/\R+/', strip_tags((string) $p->overview)))),
                    'glance' => [['Days', (int) $p->days], ['Nights', (int) $p->nights]],
                    'gallery' => $p->images->map(fn ($i) => ['src' => $i->url, 'alt' => $p->title, 'cap' => ''])->values(),
                    'include' => $inc->values(), 'exclude' => $exc->values(), 'know' => [],
                    'days' => $days->map(fn ($d) => ['t' => $d->title, 's' => '', 'ev' => [['', strip_tags((string) $d->description)]]])->values(),
                ];
            })->values();

        return response('window.LUXY_DB_PACKAGES = '.json_encode($list, JSON_HEX_TAG).';')
            ->header('Content-Type', 'application/javascript')->header('Cache-Control', 'no-cache');
    }
}

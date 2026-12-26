<?php

namespace Database\Seeders;

use App\Models\Objective;
use App\Models\TourCategory;
use App\Models\TourPackage;
use App\Models\TourSubcategory;
use App\Support\TourCatalog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Two complete demo packages (Travel and Wellness).
 * Run: php artisan db:seed --class=LuxyBizPackageDemoSeeder
 * Safe to run again: a package that already exists is left as it is.
 */
class LuxyBizPackageDemoSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $this->travel();
            $this->wellness();
        });
    }

    private function travel(): void
    {
        $category = TourCategory::all()->first(fn ($c) => $c->usesTiers())
            ?? TourCategory::create(['name' => 'Travel', 'slug' => 'travel', 'status' => true]);

        $package = $this->package($category, 'Highlands', 'Relaxation', 'demo-munnar-mist-tea-trails', 'highlands-preview.webp', [
            'title' => 'Munnar Mist & Tea Trails (Demo)',
            'location' => 'Munnar, Kerala',
            'days' => 4, 'nights' => 3, 'default_price' => 42000,
            'tour_code' => 'DEMO-TR-001',
            'is_senior_friendly' => true,
            'short_description' => 'Four unhurried days among tea estates, misty viewpoints and spice gardens, with a private car throughout.',
            'tagline' => 'Cool air, slow mornings and a landscape that rewards unhurried travel.',
            'overview' => "Drive up from Kochi into the Western Ghats and settle into a hill stay surrounded by tea.\n\nDays are gently paced, with time for walks, local food and rest.",
            'good_to_know' => [
                ['title' => 'Weather', 'text' => 'Evenings are cool all year. Carry a light jacket and closed shoes.'],
                ['title' => 'Walking', 'text' => 'Estate paths are uneven in places. Shorter routes can be arranged.'],
            ],
        ], [
            'Starts and ends' => 'Kochi airport',
            'Best months' => 'September to March',
            'Pace' => 'Relaxed',
            'Where you stay' => 'Hill view stay in Munnar',
            'Travelling as' => 'Private, for your party only',
        ], [
            // Added to the tier price for dates inside the range
            ['Peak season', '2027-01-01', '2027-03-31', 6000],
            ['Monsoon offer', '2027-06-01', '2027-08-31', 0],
            ['Festive season', '2027-09-01', '2027-12-19', 3500],
        ]);

        if (! $package) {
            return;
        }

        $days = [
            ['Arrival and drive to Munnar', 'Airport pickup, waterfall stops on the way and a quiet evening.'],
            ['Tea estates and museum', 'Guided estate walk, tea museum and tasting.'],
            ['Viewpoints and spice garden', 'Mattupetty, Echo Point and a spice garden visit.'],
            ['Return to Kochi', 'Breakfast and transfer to the airport.'],
        ];
        $included = ['Private car and driver', 'Three nights with breakfast', 'Airport transfers'];
        $excluded = ['Flights', 'Travel insurance', 'Entry tickets and personal expenses'];

        $tiers = [
            ['Silver Comfort', 42000, 'Comfortable 3-star equivalent stays and essential services.', ['3-star hill stay', 'Daily breakfast', 'Private sedan'], []],
            ['Gold Premium', 58000, 'Premium rooms with views and guided experiences.', ['4-star view room', 'Breakfast and dinner', 'Guided tea walk'], ['Daily dinner', 'Private naturalist walk']],
            ['Platinum Signature', 84000, 'Signature stays with private dining and a dedicated host.', ['Luxury estate suite', 'All meals', 'Private tea tasting'], ['All meals', 'Private tea tasting', 'Dedicated trip host']],
        ];

        foreach ($tiers as $order => [$name, $price, $description, $highlights, $extra]) {
            $tier = $package->tiers()->create([
                'name' => $name, 'price' => $price, 'description' => $description,
                'highlights' => $highlights, 'sort_order' => $order,
            ]);
            foreach ($days as $i => [$title, $text]) {
                $tier->itineraries()->create(['day_number' => $i + 1, 'title' => $title, 'description' => $text]);
            }
            foreach (['included' => array_merge($included, $extra), 'excluded' => $excluded] as $type => $items) {
                foreach ($items as $item) {
                    $tier->allInclusions()->create(['type' => $type, 'item' => $item]);
                }
            }
        }
    }

    private function wellness(): void
    {
        $category = TourCategory::all()->first(fn ($c) => TourCatalog::type($c) === 'wellness')
            ?? TourCategory::create(['name' => 'Wellness', 'slug' => 'wellness', 'status' => true]);

        $package = $this->package($category, 'Ayurveda Retreats', 'Rejuvenation', 'demo-ayurveda-3-day', 'wellness.webp', [
            'title' => '3-Day Ayurveda Short Reset (Demo)',
            'location' => 'Kerala coast',
            'days' => 3, 'nights' => 2, 'default_price' => 28000,
            'tour_code' => 'DEMO-WL-001',
            'is_senior_friendly' => true,
            'short_description' => 'A short, calm stay with a practitioner consultation, daily massage and gentle yoga.',
            'tagline' => 'Three quiet days to slow down and sleep well.',
            'overview' => "A short retreat by the coast, shaped around your energy and sleep.\n\nTreatments are chosen after a consultation on arrival.",
            'treatment_note' => 'Wellness stays are not medical treatment. Tell us about any health condition before booking.',
            'good_to_know' => [['title' => 'What to bring', 'text' => 'Loose cotton clothing and any regular medicines.']],
        ], [
            'Starts and ends' => 'Retreat on the Kerala coast',
            'Best months' => 'June to February',
            'Pace' => 'Restful',
            'Where you stay' => 'Ayurveda retreat',
        ], [
            // For packages without tiers, the season price replaces the default price
            ['Peak season', '2027-01-01', '2027-03-31', 34000],
            ['Monsoon therapy season', '2027-06-01', '2027-08-31', 31000],
        ]);

        if (! $package) {
            return;
        }

        // These rows appear as "Treatment information" on the wellness page
        foreach ([
            ['Arrival consultation', 'A conversation with the practitioner about energy, sleep and any needs.'],
            ['Abhyanga massage', 'A warm herbal oil massage to ease tension.'],
            ['Shirodhara and yoga', 'Warm oil therapy for the forehead, with gentle morning yoga.'],
        ] as $i => [$title, $text]) {
            $package->itineraries()->create(['day_number' => $i + 1, 'title' => $title, 'description' => $text]);
        }

        foreach ([
            'included' => ['Two nights with all meals', 'Practitioner consultation', 'Daily massage and yoga'],
            'excluded' => ['Flights and transfers', 'Medicines to take home', 'Personal expenses'],
        ] as $type => $items) {
            foreach ($items as $item) {
                $package->allInclusions()->create(['type' => $type, 'item' => $item]);
            }
        }
    }

    /** Package with images, key facts and seasons. Returns null when it already exists. */
    private function package(TourCategory $category, string $sub, string $objective, string $slug, string $image, array $data, array $facts, array $seasons): ?TourPackage
    {
        if (TourPackage::where('slug', $slug)->exists()) {
            return null;
        }

        $subcategory = TourSubcategory::firstOrCreate(
            ['slug' => str($sub)->slug()->toString()],
            ['tour_category_id' => $category->id, 'name' => $sub, 'status' => true]
        );
        // An existing subcategory decides the category, so the two always match
        $objective = Objective::firstOrCreate(['slug' => str($objective)->slug()->toString()], ['name' => $objective]);

        $package = TourPackage::create($data + [
            'slug' => $slug,
            'tour_category_id' => $subcategory->tour_category_id,
            'tour_subcategory_id' => $subcategory->id,
            'objective_id' => $objective->id,
            'status' => 'published',
            'is_featured' => true,
        ]);

        // Copies, so deleting a demo package never removes a website asset
        $source = public_path('frontend/assets/images/'.$image);
        if (is_file($source)) {
            $paths = [];
            foreach (['cover', 'gallery-1', 'gallery-2'] as $name) {
                $paths[$name] = "uploads/tour-packages/demo/{$slug}-{$name}.webp";
                Storage::disk('custom_storage')->put($paths[$name], file_get_contents($source));
            }
            $package->update(['cover_image' => $paths['cover']]);
            $package->images()->create(['image_path' => $paths['gallery-1'], 'sort_order' => 0]);
            $package->images()->create(['image_path' => $paths['gallery-2'], 'sort_order' => 1]);
        } else {
            $this->command?->warn("Image not found, add it from admin: {$source}");
        }

        $order = 0;
        foreach ($facts as $label => $value) {
            $package->facts()->create(['label' => $label, 'value' => $value, 'sort_order' => $order++]);
        }
        foreach ($seasons as [$name, $start, $end, $price]) {
            $package->seasons()->create(['name' => $name, 'start_date' => $start, 'end_date' => $end, 'price' => $price]);
        }

        return $package;
    }
}

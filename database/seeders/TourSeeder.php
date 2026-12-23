<?php

namespace Database\Seeders;

use App\Models\TourCategory;
use App\Models\TourPackage;
use App\Models\TourSubcategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Demo categories, subcategories and 12 published tour packages.
 * Safe to run again: records are matched by slug and their details are rebuilt.
 * Run: php artisan db:seed --class=TourSeeder
 */
class TourSeeder extends Seeder
{
    /** Folders inside the public folder. These match the admin upload controllers. */
    private const CATEGORY_DIR    = 'tour-categories';
    private const SUBCATEGORY_DIR = 'tour-subcategories';
    private const COVER_DIR       = 'tour-packages/covers';
    private const GALLERY_DIR     = 'tour-packages/gallery';

    public function run(): void
    {
        DB::transaction(function () {
            $categories = $this->categories();
            $subcategories = $this->subcategories($categories);

            foreach ($this->packages() as $data) {
                $this->package($data, $subcategories[$data['sub']]);
            }
        });
    }

    private function categories(): array
    {
        $rows = [
            'travel' => ['Travel Package', 'travel-package', 'Private Kerala journeys through hills, backwaters and coast.', 'highlands-preview.webp'],
            'wellness' => ['Wellness Package', 'wellness-package', 'Restorative Ayurveda and yoga stays at an unhurried pace.', 'pkg-wellness.jpg'],
            'combo' => ['Travel & Wellness Combo', 'travel-wellness-combo', 'Explore first, then take time to restore.', 'wellness.webp'],
        ];

        $result = [];
        $order = 1;
        foreach ($rows as $key => [$name, $slug, $text, $image]) {
            // match an existing category by slug or name, so nothing is duplicated
            $category = TourCategory::where('slug', $slug)->orWhere('name', $name)->first() ?? new TourCategory(['slug' => $slug]);
            $category->fill([
                'name' => $name,
                'short_description' => $text,
                'image' => $this->keep($category->image) ?? $this->image($image, self::CATEGORY_DIR, $slug),
                'status' => true,
                'sort_order' => $order++,
            ])->save();
            $result[$key] = $category;
        }

        return $result;
    }

    private function subcategories(array $categories): array
    {
        $rows = [
            'highlands' => ['travel', 'The Highlands', 'highlands-slider.webp'],
            'backwaters' => ['travel', 'The Backwaters', 'backwaters-preview.jpeg'],
            'coast' => ['travel', 'The Coast', 'coastals-slider.webp'],
            'ayurveda' => ['wellness', 'Ayurveda Retreats', 'pkg-wellness.jpg'],
            'yoga' => ['wellness', 'Yoga Retreats', 'wellness.webp'],
            'hills-healing' => ['combo', 'Hills and Healing', 'highlands-preview.webp'],
            'coast-healing' => ['combo', 'Coast and Healing', 'pkg-varkala.jpg'],
        ];

        $result = [];
        $order = 1;
        foreach ($rows as $slug => [$category, $name, $image]) {
            $sub = TourSubcategory::firstOrNew(['slug' => $slug]);
            $sub->fill([
                'tour_category_id' => $categories[$category]->id,
                'name' => $name,
                'image' => $this->keep($sub->image) ?? $this->image($image, self::SUBCATEGORY_DIR, $slug),
                'status' => true,
                'sort_order' => $order++,
            ])->save();
            $result[$slug] = $sub;
        }

        return $result;
    }

    private function package(array $data, TourSubcategory $sub): void
    {
        $slug = Str::slug($data['title']);
        $type = $data['type'];
        $days = count($data['days']);

        $package = TourPackage::firstOrNew(['slug' => $slug]);
        $package->fill([
            'tour_category_id' => $sub->tour_category_id,
            'tour_subcategory_id' => $sub->id,
            'title' => $data['title'],
            'location' => $data['location'],
            'days' => $days,
            'nights' => $days - 1,
            'default_price' => $data['price'],
            'cover_image' => $this->keep($package->cover_image) ?? $this->image($data['image'], self::COVER_DIR, $slug),
            'short_description' => $data['short'],
            'tagline' => $data['tagline'],
            'overview' => $data['overview'],
            'personal_information' => 'Carry a valid photo ID, light cotton clothes and comfortable walking shoes. Tell us about any dietary or health needs when you book.',
            'status' => 'published',
            'is_featured' => $type === 'travel',
        ])->save();
        $package->update(['tour_code' => 'TR-' . str_pad((string) $package->id, 6, '0', STR_PAD_LEFT)]);

        // rebuild the detail rows (tiers are updated in place so their ids stay the same)
        $package->images()->delete();
        $package->facts()->delete();
        $package->itineraries()->delete();
        $package->allInclusions()->delete();

        foreach ([$data['image'], 'pkg-meal.jpg', 'highlands-preview.webp'] as $i => $file) {
            if ($path = $this->image($file, self::GALLERY_DIR, $slug . '-' . ($i + 1))) {
                $package->images()->create(['image_path' => $path, 'sort_order' => $i]);
            }
        }

        // For combos, the facts are shown as "Part 2: Ayurveda programme".
        $facts = $data['facts'] ?? [
            'Starts and ends' => 'Kochi',
            'Best months' => 'September to March',
            'Pace' => 'Slow and unhurried',
        ];
        $i = 0;
        foreach ($facts as $label => $value) {
            $package->facts()->create(['label' => $label, 'value' => $value, 'sort_order' => $i++]);
        }

        $include = ['Accommodation with daily breakfast', 'Airport pick-up and drop', 'One named planner from booking to departure', $data['extra']];
        $exclude = ['Flights to and from Kerala', 'Travel insurance', 'Personal expenses and tips'];

        if ($type === 'travel') {
            $this->tiers($package, $data, $include, $exclude);

            return;
        }

        $this->itinerary($package->itineraries(), $data['days']);
        foreach (['included' => $include, 'excluded' => $exclude] as $kind => $items) {
            foreach ($items as $item) {
                $package->allInclusions()->create(['type' => $kind, 'item' => $item]);
            }
        }
    }

    private function tiers(TourPackage $package, array $data, array $include, array $exclude): void
    {
        $tiers = [
            ['Silver Comfort', 1, 'Comfortable stays and the essential experiences.', ['3-star stays', 'Daily breakfast', 'Private car']],
            ['Gold Premium', 1.25, 'Better rooms and more personal service.', ['4-star stays', 'Breakfast and dinner', 'Guided experiences']],
            ['Platinum Signature', 1.5, 'Our finest stays with priority service.', ['5-star stays', 'All meals', 'Premium vehicle']],
        ];

        foreach ($tiers as $order => [$name, $factor, $description, $highlights]) {
            $tier = $package->tiers()->firstOrNew(['name' => $name]);
            $tier->fill([
                'price' => round($data['price'] * $factor, -2),
                'description' => $description,
                'highlights' => $highlights,
                'sort_order' => $order,
            ])->save();

            $tier->itineraries()->delete();
            $tier->allInclusions()->delete();
            $this->itinerary($tier->itineraries(), $data['days']);
            foreach (['included' => array_merge($include, $highlights), 'excluded' => $exclude] as $kind => $items) {
                foreach ($items as $item) {
                    $tier->allInclusions()->create(['type' => $kind, 'item' => $item]);
                }
            }
        }
    }

    private function itinerary($relation, array $days): void
    {
        foreach ($days as $i => [$title, $description]) {
            (clone $relation)->create(['day_number' => $i + 1, 'title' => $title, 'description' => $description]);
        }
    }

    /** An image already saved under uploads/ (for example by the admin) is kept. */
    private function keep(?string $path): ?string
    {
        return $path && str_starts_with($path, 'uploads/') && File::exists(public_path($path)) ? $path : null;
    }

    /**
     * Copies a website image to uploads/{folder}/{name}.{ext} in the public folder.
     * Every record gets its own file, so deleting one never breaks another.
     */
    private function image(string $file, string $folder, string $name): ?string
    {
        $source = public_path('frontend/assets/images/' . $file);
        if (! File::exists($source)) {
            $this->command?->warn("Image not found: {$source}");

            return null;
        }

        $path = "uploads/{$folder}/{$name}." . pathinfo($file, PATHINFO_EXTENSION);
        File::ensureDirectoryExists(public_path(dirname($path)));
        File::copy($source, public_path($path));

        return $path;
    }

    private function packages(): array
    {
        $p = fn ($type, $sub, $title, $location, $price, $image, $short, $tagline, $overview, $extra, $days, $facts = null) =>
            compact('type', 'sub', 'title', 'location', 'price', 'image', 'short', 'tagline', 'overview', 'extra', 'days') + ($facts ? ['facts' => $facts] : []);

        $arrive = ['Arrival and welcome', 'Airport pick-up, check-in and a relaxed first evening.'];
        $leave = ['Departure', 'Breakfast, then transfer to the airport.'];

        return [
            // ---------- Travel packages ----------
            $p('travel', 'highlands', 'Munnar Mist and Tea Trails', 'Munnar', 45000, 'highlands-preview.webp',
                'Estate walks and slow mornings above the clouds.', 'Cool air and rolling tea hills.',
                'Stay among working tea estates and explore them with a local guide.', 'Guided tea estate walk',
                [$arrive, ['Tea estate walk', 'A guided walk and a tea factory visit.'], ['Valley viewpoints', 'Scenic drive with time to pause.'], $leave]),
            $p('travel', 'highlands', 'Wayanad Forest Escape', 'Wayanad', 38000, 'highlands-slider.webp',
                'Forest trails, waterfalls and village life.', 'Green hills and quiet forests.',
                'A gentle journey through caves, lakes and plantations.', 'Edakkal Caves visit',
                [$arrive, ['Edakkal Caves', 'A guided climb to the ancient rock carvings.'], ['Lakes and falls', 'Pookode Lake and Soochipara Falls.'], $leave]),
            $p('travel', 'backwaters', 'Alleppey Private Houseboat', 'Alleppey', 42000, 'pkg-alleppey.jpg',
                'A private houseboat with meals cooked on board.', 'Drift at the pace of the water.',
                'Cruise the canals and lagoons with your own boat and crew.', 'Private houseboat with cook',
                [$arrive, ['Board your houseboat', 'Cruise past paddy fields and villages.'], $leave]),
            $p('travel', 'backwaters', 'Kumarakom Lakeside Calm', 'Kumarakom', 36000, 'backwaters-preview.jpeg',
                'Lakeside stays and birdlife on Vembanad.', 'Still water and soft evenings.',
                'Unhurried days beside the lake with a canoe trip and bird walk.', 'Village canoe trip',
                [$arrive, ['Bird sanctuary', 'A morning walk with a naturalist.'], ['Canoe day', 'Narrow canals and a village lunch.'], $leave]),
            $p('travel', 'coast', 'Varkala Cliffside Calm', 'Varkala', 40000, 'pkg-varkala.jpg',
                'A cliff-top villa and long evenings by the sea.', 'Red cliffs above the Arabian Sea.',
                'Beach mornings, cliff walks and fresh seafood.', 'Seafood dinner',
                [$arrive, ['Cliff walk', 'Walk the cliff path and swim.'], ['Fishing village', 'Watch the boats come in.'], $leave]),
            $p('travel', 'coast', 'Fort Kochi Heritage Coast', 'Fort Kochi', 28000, 'coastals-slider.webp',
                'Old harbour lanes, spice markets and sea air.', 'Stories on every street.',
                'Explore the old town with a guide who knows its history.', 'Heritage walking tour',
                [$arrive, ['Heritage walk', 'Fishing nets, Jew Town and Mattancherry Palace.'], $leave]),

            // ---------- Wellness packages (the itinerary is shown as "Treatment information") ----------
            $p('wellness', 'ayurveda', 'Ayurveda Short Reset', 'Kerala coast', 32000, 'pkg-wellness.jpg',
                'Daily massage, yoga and light meals.', 'Three days to slow down.',
                'A compact retreat for stress relief and better sleep.', 'Daily Ayurvedic meals',
                [['Consultation', 'A practitioner plans your stay.'], ['Abhyanga massage', 'Warm herbal-oil massage.'], ['Shirodhara', 'Calming warm-oil therapy.']]),
            $p('wellness', 'ayurveda', 'Ayurveda Rest and Restore', 'Kerala coast', 68000, 'wellness.webp',
                'A week of personalised therapies and yoga.', 'Return home at a gentler pace.',
                'Treatments build gradually with time to rest between them.', 'Daily treatment sessions',
                [['Consultation', 'Your plan is set.'], ['Abhyanga', 'Full-body oil massage.'], ['Swedana', 'Gentle herbal steam.'], ['Shirodhara', 'Warm-oil therapy.'], ['Njavara Kizhi', 'Rice and herb poultice.'], ['Review', 'Progress check and rest.'], ['Closing session', 'Take-home routine.']]),
            $p('wellness', 'yoga', 'Sunrise Yoga Retreat', 'Varkala', 30000, 'woman-practicing-yoga-traditional-balinesse-gazebo.jpg.jpeg',
                'Morning yoga, meditation and sea walks.', 'Begin each day with calm.',
                'A light, friendly programme suited to beginners.', 'Daily yoga and meditation',
                [['Gentle yoga', 'An easy first session.'], ['Breathing practice', 'Pranayama by the sea.'], ['Meditation', 'Guided evening meditation.'], ['Closing flow', 'A final sunrise practice.']]),

            // ---------- Combos (itinerary = Part 1 journey, facts = Part 2 programme) ----------
            $p('combo', 'hills-healing', 'Munnar Hills and Ayurveda Unwind', 'Munnar and Kovalam', 82000, 'highlands-preview.webp',
                'Tea hills first, then massage and yoga.', 'Walk, then unwind.',
                'Three days in Munnar followed by a restorative retreat.', 'Ayurveda consultation',
                [$arrive, ['Tea estates', 'Guided estate walk.'], ['To the retreat', 'Scenic drive to the coast.'], ['Retreat day', 'Treatments and rest.'], $leave],
                ['Abhyanga massage' => 'Daily warm-oil massage.', 'Yoga' => 'Morning sessions with a teacher.', 'Meals' => 'Light Ayurvedic food.']),
            $p('combo', 'hills-healing', 'Wayanad Trails and Restore', 'Wayanad', 74000, 'highlands-slider.webp',
                'Forest trails followed by quiet restoration.', 'Adventure, then stillness.',
                'Explore Wayanad before settling into a calm programme.', 'Guided forest walk',
                [$arrive, ['Caves and lakes', 'Edakkal Caves and Pookode Lake.'], ['Forest walk', 'A guided trail.'], ['Retreat day', 'Treatments and rest.'], $leave],
                ['Swedana' => 'Gentle herbal steam.', 'Meditation' => 'Guided evening practice.']),
            $p('combo', 'coast-healing', 'Varkala Coast and Wellness', 'Varkala', 78000, 'pkg-varkala.jpg',
                'Sea cliffs and Ayurveda in one journey.', 'Sea air and a slower rhythm.',
                'Coastal sightseeing followed by personalised therapies.', 'Cliff walk with a guide',
                [$arrive, ['Cliff walk', 'Beach path and viewpoints.'], ['Retreat begins', 'Consultation and massage.'], ['Retreat day', 'Yoga and treatments.'], $leave],
                ['Shirodhara' => 'Warm-oil therapy.', 'Yoga' => 'Sunrise practice.', 'Diet plan' => 'Meals suited to you.']),
        ];
    }
}
<?php

namespace Database\Seeders;

use App\Models\CmsTestimonial;
use App\Models\TourPackage;
use Illuminate\Database\Seeder;

/** Sample text for testing only. Replace with real, approved customer reviews before launch. */
class CmsTestimonialSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['Sample Guest 1', 5, 'alleppey-houseboat-escape', 'Sample review: the houseboat night was calm and well looked after.'],
            ['Sample Guest 2', 5, 'munnar-mist-and-tea-trails', 'Sample review: our planner adjusted the route when the weather changed.'],
            ['Sample Guest 3', 4, 'munnar-hills-and-ayurveda', 'Sample review: travel followed by wellness left us properly rested.'],
        ];

        foreach ($items as $order => [$name, $rating, $slug, $text]) {
            CmsTestimonial::withTrashed()->updateOrCreate(['customer_name' => $name], [
                'tour_package_id' => TourPackage::where('slug', $slug)->value('id'),
                'rating' => $rating,
                'testimonial' => $text,
                'status' => 'published',
                'published_at' => now(),
                'sort_order' => $order + 1,
            ]);
        }
    }
}

<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class CustomizePackageSeeder extends Seeder
{
    public function run(): void
    {
        // Link to existing records if there are any (table names assumed).
        $categoryId = Schema::hasTable('tour_categories') ? DB::table('tour_categories')->value('id') : null;
        $packageId  = Schema::hasTable('tour_packages') ? DB::table('tour_packages')->value('id') : null;

        // Sample data: name, category, description, places [name, description, price]
        $packages = [
            ['Munnar Hill Escape', 'Domestic', 'Build your own hill station holiday in Munnar.', [
                ['Eravikulam National Park', 'Home of the Nilgiri tahr.', 500],
                ['Tea Museum', 'Learn how Munnar tea is made.', 300],
                ['Mattupetty Dam', 'Lake views and boating.', 400],
            ]],
            ['Alleppey Backwaters', 'Domestic', 'Choose your backwater experiences.', [
                ['Houseboat Cruise', 'Day cruise through the backwaters.', 6500],
                ['Alappuzha Beach', 'Evening by the sea.', 0],
                ['Village Canoe Tour', 'Guided ride through narrow canals.', 1200],
            ]],
            ['Dubai Highlights', 'International', 'Pick the Dubai attractions you want.', [
                ['Burj Khalifa', 'Observation deck visit.', 4500],
                ['Desert Safari', 'Dune drive with dinner.', 3500],
                ['Dubai Marina Cruise', 'Evening dhow cruise.', 2800],
            ]],
        ];

        DB::transaction(function () use ($packages, $categoryId, $packageId) {
            foreach ($packages as $index => [$name, $category, $description, $places]) {
                $slug = Str::slug($name);

                DB::table('customize_packages')->updateOrInsert(
                    ['slug' => $slug],
                    [
                        'name'             => $name,
                        'tour_category_id' => $categoryId,
                        'tour_package_id'  => $packageId,
                        'category'         => $category,
                        'description'      => $description,
                        'image'            => null,
                        'is_active'        => 1,
                        'sort_order'       => $index + 1,
                        'created_at'       => now(),
                        'updated_at'       => now(),
                    ]
                );

                $customizePackageId = DB::table('customize_packages')->where('slug', $slug)->value('id');

                foreach ($places as $order => [$placeName, $placeDescription, $price]) {
                    DB::table('customize_places')->updateOrInsert(
                        ['customize_package_id' => $customizePackageId, 'name' => $placeName],
                        [
                            'description' => $placeDescription,
                            'price'       => $price,
                            'is_active'   => 1,
                            'sort_order'  => $order + 1,
                            'created_at'  => now(),
                            'updated_at'  => now(),
                        ]
                    );
                }
            }
        });
    }
}
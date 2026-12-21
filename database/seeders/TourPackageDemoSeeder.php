<?php

namespace Database\Seeders;

use App\Models\TourCategory;
use App\Models\TourSubcategory;
use App\Models\TourPackage;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TourPackageDemoSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {

            // -------------------------------------------------
            // 1. CREATE CATEGORY
            // -------------------------------------------------

            $category = TourCategory::updateOrCreate(
                ['slug' => 'adventure-tours'],
                [
                    'name' => 'Adventure Tours',
                    'status' => true,
                ]
            );

            // -------------------------------------------------
            // 2. CREATE SUBCATEGORY
            // -------------------------------------------------

            $subcategory = TourSubcategory::updateOrCreate(
                ['slug' => 'international-tours'],
                [
                    'tour_category_id' => $category->id,
                    'name' => 'International Tours',
                    'status' => true,
                ]
            );

            // -------------------------------------------------
            // 3. TOUR PACKAGE DATA
            // -------------------------------------------------

            $packages = [

                [
                    'title' => 'Magical Kashmir Escape',
                    'slug' => 'magical-kashmir-escape',
                    'location' => 'Kashmir, India',
                    'days' => 6,
                    'nights' => 5,
                    'tagline' => 'Discover the beauty of Kashmir',
                    'short_description' => 'Experience beautiful valleys, mountains and lakes in Kashmir.',
                    'overview' => 'Explore the beautiful destinations of Kashmir with comfortable accommodation, sightseeing and memorable experiences.',
                    'personal_information' => 'Carry warm clothes, valid identification and comfortable walking shoes.',

                    'facts' => [
                        ['label' => 'Duration', 'value' => '6 Days / 5 Nights'],
                        ['label' => 'Best Months', 'value' => 'March to October'],
                        ['label' => 'Destination', 'value' => 'Kashmir'],
                        ['label' => 'Tour Type', 'value' => 'Adventure'],
                    ],

                    'seasons' => [
                        [
                            'name' => 'Summer Season',
                            'start_date' => '2027-03-01',
                            'end_date' => '2027-06-30',
                            'price' => 3000,
                        ],
                        [
                            'name' => 'Winter Season',
                            'start_date' => '2027-11-01',
                            'end_date' => '2028-02-29',
                            'price' => 5000,
                        ],
                    ],

                    'tiers' => [
                        [
                            'name' => 'Standard Package',
                            'price' => 25000,
                            'description' => 'Comfortable accommodation and standard sightseeing.',
                            'highlights' => [
                                'Standard hotel accommodation',
                                'Daily breakfast',
                                'Airport transfers',
                            ],
                            'itineraries' => [
                                ['day_number' => 1, 'title' => 'Arrival in Srinagar', 'description' => 'Arrive at Srinagar and transfer to your hotel.'],
                                ['day_number' => 2, 'title' => 'Srinagar Sightseeing', 'description' => 'Explore Dal Lake and Mughal Gardens.'],
                                ['day_number' => 3, 'title' => 'Gulmarg Excursion', 'description' => 'Enjoy the scenic beauty of Gulmarg.'],
                                ['day_number' => 4, 'title' => 'Pahalgam Visit', 'description' => 'Visit the beautiful valleys of Pahalgam.'],
                                ['day_number' => 5, 'title' => 'Local Exploration', 'description' => 'Enjoy local shopping and sightseeing.'],
                                ['day_number' => 6, 'title' => 'Departure', 'description' => 'Transfer to the airport.'],
                            ],
                            'included' => [
                                'Hotel accommodation',
                                'Daily breakfast',
                                'Airport transfers',
                                'Sightseeing transfers',
                            ],
                            'excluded' => [
                                'Airfare',
                                'Personal expenses',
                                'Entry tickets',
                            ],
                        ],

                        [
                            'name' => 'Premium Package',
                            'price' => 35000,
                            'description' => 'Premium accommodation and additional travel comfort.',
                            'highlights' => [
                                'Premium hotel accommodation',
                                'Daily breakfast and dinner',
                                'Private transfers',
                            ],
                            'itineraries' => [
                                ['day_number' => 1, 'title' => 'Arrival in Srinagar', 'description' => 'Private transfer and hotel check-in.'],
                                ['day_number' => 2, 'title' => 'Srinagar Experience', 'description' => 'Enjoy sightseeing and a Dal Lake experience.'],
                                ['day_number' => 3, 'title' => 'Gulmarg Excursion', 'description' => 'Explore Gulmarg with private transfers.'],
                                ['day_number' => 4, 'title' => 'Pahalgam Experience', 'description' => 'Discover the beautiful landscapes of Pahalgam.'],
                                ['day_number' => 5, 'title' => 'Leisure Day', 'description' => 'Enjoy a relaxed day at your hotel.'],
                                ['day_number' => 6, 'title' => 'Departure', 'description' => 'Private airport transfer.'],
                            ],
                            'included' => [
                                'Premium hotel accommodation',
                                'Breakfast and dinner',
                                'Private airport transfers',
                                'Private sightseeing transfers',
                            ],
                            'excluded' => [
                                'Airfare',
                                'Personal expenses',
                                'Optional activities',
                            ],
                        ],
                    ],
                ],

                [
                    'title' => 'Kerala Backwater Experience',
                    'slug' => 'kerala-backwater-experience',
                    'location' => 'Alleppey, Kerala, India',
                    'days' => 4,
                    'nights' => 3,
                    'tagline' => 'Experience the beauty of Kerala',
                    'short_description' => 'Enjoy Kerala backwaters, houseboats and traditional hospitality.',
                    'overview' => 'Experience the peaceful backwaters of Kerala, beautiful landscapes and traditional Kerala food.',
                    'personal_information' => 'Carry comfortable clothes and personal essentials.',

                    'facts' => [
                        ['label' => 'Duration', 'value' => '4 Days / 3 Nights'],
                        ['label' => 'Best Months', 'value' => 'October to March'],
                        ['label' => 'Destination', 'value' => 'Alleppey'],
                        ['label' => 'Tour Type', 'value' => 'Nature'],
                    ],

                    'seasons' => [
                        [
                            'name' => 'Regular Season',
                            'start_date' => '2027-01-01',
                            'end_date' => '2027-05-31',
                            'price' => 1500,
                        ],
                        [
                            'name' => 'Peak Season',
                            'start_date' => '2027-10-01',
                            'end_date' => '2027-12-31',
                            'price' => 2500,
                        ],
                    ],

                    'tiers' => [
                        [
                            'name' => 'Standard Houseboat',
                            'price' => 12000,
                            'description' => 'Enjoy a comfortable houseboat stay.',
                            'highlights' => [
                                'Standard houseboat',
                                'Traditional Kerala meals',
                                'Backwater cruise',
                            ],
                            'itineraries' => [
                                ['day_number' => 1, 'title' => 'Arrival in Alleppey', 'description' => 'Arrive and explore Alleppey.'],
                                ['day_number' => 2, 'title' => 'Houseboat Experience', 'description' => 'Enjoy a backwater cruise and houseboat stay.'],
                                ['day_number' => 3, 'title' => 'Village Exploration', 'description' => 'Explore local villages and nearby attractions.'],
                                ['day_number' => 4, 'title' => 'Departure', 'description' => 'Check out and depart.'],
                            ],
                            'included' => [
                                'Houseboat accommodation',
                                'Meals during houseboat stay',
                                'Backwater cruise',
                            ],
                            'excluded' => [
                                'Transportation to Alleppey',
                                'Personal expenses',
                                'Optional activities',
                            ],
                        ],

                        [
                            'name' => 'Luxury Houseboat',
                            'price' => 20000,
                            'description' => 'Premium houseboat experience with additional comfort.',
                            'highlights' => [
                                'Luxury houseboat',
                                'Premium meals',
                                'Private cruise experience',
                            ],
                            'itineraries' => [
                                ['day_number' => 1, 'title' => 'Arrival', 'description' => 'Arrive in Alleppey and enjoy local sightseeing.'],
                                ['day_number' => 2, 'title' => 'Luxury Cruise', 'description' => 'Enjoy a luxury houseboat cruise.'],
                                ['day_number' => 3, 'title' => 'Relaxation', 'description' => 'Enjoy the peaceful backwaters.'],
                                ['day_number' => 4, 'title' => 'Departure', 'description' => 'Check out and depart.'],
                            ],
                            'included' => [
                                'Luxury houseboat accommodation',
                                'Premium meals',
                                'Private cruise',
                                'Welcome refreshments',
                            ],
                            'excluded' => [
                                'Transportation',
                                'Personal expenses',
                                'Additional activities',
                            ],
                        ],
                    ],
                ],

                [
                    'title' => 'Dubai City and Desert Adventure',
                    'slug' => 'dubai-city-desert-adventure',
                    'location' => 'Dubai, UAE',
                    'days' => 5,
                    'nights' => 4,
                    'tagline' => 'Explore the modern city of Dubai',
                    'short_description' => 'Discover Dubai city attractions and enjoy an exciting desert safari.',
                    'overview' => 'Explore the famous attractions of Dubai, enjoy shopping and experience an unforgettable desert safari.',
                    'personal_information' => 'Carry your passport and check applicable visa requirements before travelling.',

                    'facts' => [
                        ['label' => 'Duration', 'value' => '5 Days / 4 Nights'],
                        ['label' => 'Best Months', 'value' => 'November to March'],
                        ['label' => 'Destination', 'value' => 'Dubai'],
                        ['label' => 'Tour Type', 'value' => 'International'],
                    ],

                    'seasons' => [
                        [
                            'name' => 'Winter Season',
                            'start_date' => '2027-11-01',
                            'end_date' => '2028-03-31',
                            'price' => 4000,
                        ],
                        [
                            'name' => 'Summer Season',
                            'start_date' => '2027-04-01',
                            'end_date' => '2027-10-31',
                            'price' => 2000,
                        ],
                    ],

                    'tiers' => [
                        [
                            'name' => 'Classic Dubai',
                            'price' => 45000,
                            'description' => 'Explore Dubai with comfortable accommodation and sightseeing.',
                            'highlights' => [
                                'Hotel accommodation',
                                'Dubai city tour',
                                'Desert safari',
                            ],
                            'itineraries' => [
                                ['day_number' => 1, 'title' => 'Arrival in Dubai', 'description' => 'Airport transfer and hotel check-in.'],
                                ['day_number' => 2, 'title' => 'Dubai City Tour', 'description' => 'Explore famous city attractions.'],
                                ['day_number' => 3, 'title' => 'Desert Safari', 'description' => 'Enjoy a desert safari experience.'],
                                ['day_number' => 4, 'title' => 'Shopping Day', 'description' => 'Explore Dubai shopping destinations.'],
                                ['day_number' => 5, 'title' => 'Departure', 'description' => 'Transfer to the airport.'],
                            ],
                            'included' => [
                                'Hotel accommodation',
                                'Airport transfers',
                                'Dubai city tour',
                                'Desert safari',
                            ],
                            'excluded' => [
                                'International airfare',
                                'Visa charges',
                                'Personal expenses',
                            ],
                        ],

                        [
                            'name' => 'Premium Dubai',
                            'price' => 60000,
                            'description' => 'Premium accommodation and enhanced sightseeing experience.',
                            'highlights' => [
                                'Premium hotel accommodation',
                                'Private city transfers',
                                'Premium desert safari',
                            ],
                            'itineraries' => [
                                ['day_number' => 1, 'title' => 'Arrival', 'description' => 'Private airport transfer and hotel check-in.'],
                                ['day_number' => 2, 'title' => 'Premium City Tour', 'description' => 'Explore Dubai attractions with private transfers.'],
                                ['day_number' => 3, 'title' => 'Desert Adventure', 'description' => 'Enjoy a premium desert safari.'],
                                ['day_number' => 4, 'title' => 'Leisure and Shopping', 'description' => 'Enjoy shopping and leisure activities.'],
                                ['day_number' => 5, 'title' => 'Departure', 'description' => 'Private airport transfer.'],
                            ],
                            'included' => [
                                'Premium hotel accommodation',
                                'Private airport transfers',
                                'City sightseeing',
                                'Premium desert safari',
                            ],
                            'excluded' => [
                                'International airfare',
                                'Visa charges',
                                'Personal expenses',
                            ],
                        ],
                    ],
                ],
            ];

            // -------------------------------------------------
            // 4. CREATE PACKAGES AND RELATED DATA
            // -------------------------------------------------

            foreach ($packages as $data) {

                $package = TourPackage::updateOrCreate(
                    ['slug' => $data['slug']],
                    [
                        'tour_category_id' => $category->id,
                        'tour_subcategory_id' => $subcategory->id,
                        'title' => $data['title'],
                        'location' => $data['location'],
                        'days' => $data['days'],
                        'nights' => $data['nights'],
                        'tagline' => $data['tagline'],
                        'short_description' => $data['short_description'],
                        'overview' => $data['overview'],
                        'personal_information' => $data['personal_information'],
                        'status' => true,
                        'is_featured' => false,
                    ]
                );

                $package->update([
                    'tour_code' => 'TR-' . str_pad(
                        (string) $package->id,
                        6,
                        '0',
                        STR_PAD_LEFT
                    ),
                ]);

                // Key facts
                $package->facts()->delete();

                foreach ($data['facts'] as $index => $fact) {
                    $package->facts()->create([
                        'label' => $fact['label'],
                        'value' => $fact['value'],
                        'sort_order' => $index,
                    ]);
                }

                // Seasons
                $package->seasons()->delete();

                foreach ($data['seasons'] as $season) {
                    $package->seasons()->create($season);
                }

                // Tiers and their related records
                $package->tiers()->delete();

                foreach ($data['tiers'] as $index => $tierData) {

                    $tier = $package->tiers()->create([
                        'name' => $tierData['name'],
                        'price' => $tierData['price'],
                        'description' => $tierData['description'],
                        'highlights' => $tierData['highlights'],
                        'sort_order' => $index,
                    ]);

                    // Itinerary
                    foreach ($tierData['itineraries'] as $day) {
                        $tier->itineraries()->create($day);
                    }

                    // Included and excluded items
                    foreach ($tierData['included'] as $item) {
                        $tier->allInclusions()->create([
                            'type' => 'included',
                            'item' => $item,
                        ]);
                    }

                    foreach ($tierData['excluded'] as $item) {
                        $tier->allInclusions()->create([
                            'type' => 'excluded',
                            'item' => $item,
                        ]);
                    }
                }
            }

        });

        $this->command->info('Demo tour categories, subcategories and packages created successfully!');
    }
}

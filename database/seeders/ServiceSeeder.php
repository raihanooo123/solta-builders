<?php

namespace Database\Seeders;

use App\Models\Service;
use App\Models\ServiceCategory;
use Illuminate\Database\Seeder;

/**
 * Baseline service catalogue. Copy is deliberately factual and claim-free;
 * full page bodies are written in the admin.
 */
class ServiceSeeder extends Seeder
{
    public function run(): void
    {
        $catalogue = [
            [
                'name' => 'Extensions & Conversions',
                'slug' => 'extensions-conversions',
                'summary' => 'Adding space to your home, outwards or upwards.',
                'services' => [
                    ['name' => 'House Extensions', 'slug' => 'house-extensions', 'menu_label' => 'Extensions', 'is_featured' => true,
                        'summary' => 'Single-storey, double-storey, side-return and wraparound extensions, from groundworks to finishing.'],
                    ['name' => 'Loft Conversions', 'slug' => 'loft-conversions', 'is_featured' => true,
                        'summary' => 'Dormer, hip-to-gable, mansard and Velux loft conversions that turn unused roof space into rooms.'],
                    ['name' => 'Garage Conversions', 'slug' => 'garage-conversions',
                        'summary' => 'Converting integral and attached garages into habitable rooms, including insulation, windows and services.'],
                ],
            ],
            [
                'name' => 'Renovation & Refurbishment',
                'slug' => 'renovation-refurbishment',
                'summary' => 'Transforming the space you already have.',
                'services' => [
                    ['name' => 'Full House Renovations', 'slug' => 'house-renovations', 'menu_label' => 'House Renovations', 'is_featured' => true,
                        'summary' => 'Whole-house refurbishments managed as a single project, including strip-out, structural work, services and finishes.'],
                    ['name' => 'Kitchen Renovations', 'slug' => 'kitchen-renovations',
                        'summary' => 'Kitchen refits and layout changes, including building work, plumbing, electrics, plastering and fitting.'],
                    ['name' => 'Bathroom Renovations', 'slug' => 'bathroom-renovations',
                        'summary' => 'Bathroom and en-suite refits, including wet rooms, tiling, plumbing and electrics.'],
                    ['name' => 'Internal Alterations', 'slug' => 'internal-alterations',
                        'summary' => 'Removing load-bearing and partition walls, open-plan knock-throughs, steel beams and reconfigured layouts.'],
                ],
            ],
            [
                'name' => 'Structural & External Works',
                'slug' => 'structural-external-works',
                'summary' => 'The groundwork and structure behind every build.',
                'services' => [
                    ['name' => 'Groundworks & Foundations', 'slug' => 'groundworks-foundations', 'menu_label' => 'Groundworks',
                        'summary' => 'Excavation, foundations, drainage and slabs for extensions, new builds and outbuildings.'],
                    ['name' => 'Brickwork & Masonry', 'slug' => 'brickwork-masonry', 'menu_label' => 'Brickwork',
                        'summary' => 'New brickwork, blockwork, garden walls, repointing and repairs to existing masonry.'],
                ],
            ],
            [
                'name' => 'Commercial',
                'slug' => 'commercial',
                'summary' => 'Building work for businesses and landlords.',
                'services' => [
                    ['name' => 'Commercial Refurbishments', 'slug' => 'commercial-refurbishments', 'menu_label' => 'Commercial Refurbs',
                        'summary' => 'Refurbishment and fit-out of shops, offices and rental properties, planned around your operations.'],
                ],
            ],
        ];

        foreach ($catalogue as $categoryOrder => $categoryData) {
            $category = ServiceCategory::query()->updateOrCreate(
                ['slug' => $categoryData['slug']],
                [
                    'name' => $categoryData['name'],
                    'summary' => $categoryData['summary'],
                    'sort_order' => $categoryOrder,
                    'is_published' => true,
                    'is_demo' => false,
                ],
            );

            foreach ($categoryData['services'] as $serviceOrder => $serviceData) {
                Service::query()->updateOrCreate(
                    ['slug' => $serviceData['slug']],
                    [
                        'service_category_id' => $category->id,
                        'name' => $serviceData['name'],
                        'menu_label' => $serviceData['menu_label'] ?? null,
                        'summary' => $serviceData['summary'],
                        'is_featured' => $serviceData['is_featured'] ?? false,
                        'show_in_menu' => true,
                        'is_published' => true,
                        'sort_order' => $serviceOrder,
                        'is_demo' => false,
                    ],
                );
            }
        }
    }
}

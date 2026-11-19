<?php

use App\Enums\AreaType;
use App\Models\Area;
use Database\Seeders\AreasContentSeeder;
use Inertia\Testing\AssertableInertia;

test('the areas index lists counties and towns, linking only those with pages', function () {
    $this->seed(AreasContentSeeder::class);
    $region = Area::factory()->create(['type' => AreaType::Region, 'name' => 'Home Counties']);
    $county = Area::factory()->create(['type' => AreaType::County, 'name' => 'Hertfordshire', 'parent_id' => $region->id]);
    Area::factory()->create(['type' => AreaType::Town, 'name' => 'St Albans', 'slug' => 'st-albans', 'parent_id' => $county->id, 'show_page' => true]);
    Area::factory()->create(['type' => AreaType::Town, 'name' => 'Hitchin', 'parent_id' => $county->id]);

    $this->get('/areas')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('areas/index')
            ->where('sections.0.type', 'hero')
            ->where('sections.0.breadcrumbs.1', ['label' => 'Areas we cover', 'href' => null])
            ->where('sections.1.type', 'areas')
            ->where('sections.1.groups.0.name', 'Hertfordshire')
            ->where('sections.1.groups.0.areas', [['name' => 'Hitchin', 'href' => null], ['name' => 'St Albans', 'href' => '/areas/st-albans']])
            ->where('seo.title', 'Covering London and the Home Counties | Solta Builders'));
});

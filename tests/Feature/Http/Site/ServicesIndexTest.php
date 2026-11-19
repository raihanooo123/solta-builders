<?php

use App\Enums\PageSectionType;
use App\Models\PageSection;
use App\Models\SeoMeta;
use App\Models\Service;
use App\Models\ServiceCategory;
use Database\Seeders\ServicesContentSeeder;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    $this->seed(ServicesContentSeeder::class);
});

test('the services index lists published services by category with jump links', function () {
    $extensions = ServiceCategory::factory()->create(['name' => 'Extensions', 'slug' => 'extensions', 'sort_order' => 0]);
    $renovation = ServiceCategory::factory()->create(['name' => 'Renovation', 'slug' => 'renovation', 'sort_order' => 1]);
    Service::factory()->for($extensions, 'category')->create(['name' => 'Loft Conversions']);
    Service::factory()->for($renovation, 'category')->create(['name' => 'Kitchens']);
    Service::factory()->for($renovation, 'category')->unpublished()->create(['name' => 'Hidden']);

    $this->get('/services')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('services/index')
            ->where('sections.0.type', 'hero')
            ->where('sections.0.breadcrumbs.1', ['label' => 'Services', 'href' => null])
            ->where('sections.1.type', 'services')
            ->where('sections.1.categoryNav', true)
            ->where('sections.1.allHref', null)
            ->where('sections.1.categories.0.slug', 'extensions')
            ->where('sections.1.categories.1.services', fn ($services) => collect($services)->pluck('name')->all() === ['Kitchens'])
            ->where('seo.title', 'Building services | Solta Builders'));
});

test('index SEO comes from the hero section’s SEO fields when set', function () {
    $hero = PageSection::query()->where('page', 'services')->where('type', PageSectionType::Hero)->firstOrFail();
    SeoMeta::factory()->create(['seoable_type' => 'page_section', 'seoable_id' => $hero->id, 'meta_title' => 'Builders in Luton: services', 'meta_description' => 'All our services.', 'canonical_url' => null, 'noindex' => false]);

    $this->get('/services')->assertSee('<title inertia>Builders in Luton: services</title>', escape: false);
});

test('index structured data has breadcrumbs', function () {
    preg_match('#<script type="application/ld\+json">(.*?)</script>#s', (string) $this->get('/services')->getContent(), $match);
    $graph = collect(json_decode($match[1], true, flags: JSON_THROW_ON_ERROR)['@graph'])->keyBy('@type');

    expect(collect($graph['BreadcrumbList']['itemListElement'])->pluck('name')->all())->toBe(['Home', 'Services']);
});

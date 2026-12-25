<?php

use App\Enums\AreaType;
use App\Enums\ProjectType;
use App\Models\Area;
use App\Models\Faq;
use App\Models\Project;
use App\Models\Service;
use App\Models\Testimonial;
use App\Settings\SiteSettings;
use App\Support\OwnershipWording;
use App\Support\PublicCache;
use Database\Seeders\AreasContentSeeder;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    $this->seed(AreasContentSeeder::class);
    $this->region = Area::factory()->create(['type' => AreaType::Region, 'name' => 'Home Counties', 'slug' => 'home-counties']);
    $this->county = Area::factory()->create(['type' => AreaType::County, 'name' => 'Hertfordshire', 'slug' => 'hertfordshire', 'parent_id' => $this->region->id, 'show_page' => true, 'intro' => 'Building work across Hertfordshire.', 'body' => 'County text.']);
    $this->town = Area::factory()->create(['type' => AreaType::Town, 'name' => 'St Albans', 'slug' => 'st-albans', 'parent_id' => $this->county->id, 'show_page' => true, 'intro' => 'Extensions in St Albans.', 'body' => "## Local homes\n\nVictorian terraces."]);
});

function areaProps(string $slug): array
{
    PublicCache::flush();

    return test()->get('/areas/'.$slug)->assertOk()->viewData('page')['props'];
}

test('an area page renders its hero, breadcrumbs through ancestors with pages, and main text', function () {
    $this->get('/areas/st-albans')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('areas/show')
            ->where('hero.heading', 'St Albans')
            ->where('hero.eyebrow', 'Hertfordshire')
            ->where('hero.intro', 'Extensions in St Albans.')
            ->where('hero.breadcrumbs', fn ($crumbs) => collect($crumbs)->pluck('label')->all() === ['Home', 'Areas we cover', 'Hertfordshire', 'St Albans'])
            ->where('hero.breadcrumbs.2.href', '/areas/hertfordshire')
            ->where('bodyHtml', fn (string $html) => str_contains($html, '<h2>Local homes</h2>'))
            ->where('seo.title', 'Builders in St Albans | Solta Builders'));
});

test('areas without a page, demo areas (when off) and unknown slugs return 404', function () {
    $hidden = Area::factory()->create(['show_page' => false]);
    $this->get('/areas/'.$hidden->slug)->assertNotFound();
    $this->get('/areas/home-counties')->assertNotFound();
    $this->get('/areas/nowhere')->assertNotFound();

    config(['solta.show_demo_data' => false]);
    $demo = Area::factory()->create(['show_page' => true, 'is_demo' => true]);
    $this->get('/areas/'.$demo->slug)->assertNotFound();
});

test('reviews come from the area, and a county page includes its towns', function () {
    Testimonial::factory()->create(['area_id' => $this->town->id, 'author_name' => 'Town customer']);
    Testimonial::factory()->create(['area_id' => $this->county->id, 'author_name' => 'County customer']);
    Testimonial::factory()->create(['area_id' => null, 'author_name' => 'Elsewhere']);

    $townReviews = collect(areaProps('st-albans')['sections'])->firstWhere('type', 'testimonials')['testimonials'];
    $countyReviews = collect(areaProps('hertfordshire')['sections'])->firstWhere('type', 'testimonials')['testimonials'];

    expect(collect($townReviews)->pluck('authorName')->all())->toBe(['Town customer'])
        ->and(collect($countyReviews)->pluck('authorName')->sort()->values()->all())->toBe(['County customer', 'Town customer']);
});

test('projects include the towns below a county, keep their labels, respect the minimum and never include examples', function () {
    app(SiteSettings::class)->fill(['portfolio_min_projects' => 2])->save();
    Project::factory()->withCover()->create(['area_id' => $this->town->id, 'type' => ProjectType::PriorTeam, 'title' => 'Earlier dormer']);
    Project::factory()->create(['area_id' => $this->town->id, 'type' => ProjectType::Example, 'title' => 'Example dormer']);

    // Examples don't count towards the minimum.
    expect(collect(areaProps('hertfordshire')['sections'])->pluck('type'))->not->toContain('projects');

    Project::factory()->withCover()->create(['type' => ProjectType::Completed]);
    $projects = collect(areaProps('hertfordshire')['sections'])->firstWhere('type', 'projects');

    expect($projects['heading'])->toBe('Projects in Hertfordshire')
        ->and(collect($projects['projects'])->pluck('title')->all())->toBe(['Earlier dormer'])
        ->and($projects['projects'][0]['badge'])->toBe(ProjectType::PriorTeam->publicBadge())
        ->and($projects['projects'][0]['disclosure'])->toBe(ProjectType::PriorTeam->publicDisclosure());
});

test('nearby areas list only areas with pages: the towns below, then neighbours', function () {
    Area::factory()->create(['type' => AreaType::Town, 'name' => 'Harpenden', 'slug' => 'harpenden', 'parent_id' => $this->county->id, 'show_page' => true]);
    Area::factory()->create(['type' => AreaType::Town, 'name' => 'Hitchin', 'parent_id' => $this->county->id, 'show_page' => false]);

    $county = collect(areaProps('hertfordshire')['sections'])->firstWhere('type', 'nearby_areas');
    $town = collect(areaProps('st-albans')['sections'])->firstWhere('type', 'nearby_areas');

    expect(collect($county['areas'])->pluck('name')->all())->toBe(['Harpenden', 'St Albans'])
        ->and(collect($town['areas'])->pluck('name')->all())->toBe(['Harpenden']);
});

test('template headings name the area, and FAQs and services appear', function () {
    Faq::factory()->create(['faqable_type' => 'area', 'faqable_id' => $this->town->id, 'question' => 'Do I need planning in St Albans?']);
    Service::factory()->create(['name' => 'Loft Conversions']);

    $sections = collect(areaProps('st-albans')['sections'])->keyBy('type');

    expect($sections['faqs']['heading'])->toBe('Questions about building work in St Albans')
        ->and($sections['related_services']['heading'])->toBe('Services in St Albans')
        ->and(collect($sections['related_services']['services'])->pluck('name'))->toContain('Loft Conversions');
});

test('structured data describes the page and its area, with breadcrumbs', function () {
    preg_match('#<script type="application/ld\+json">(.*?)</script>#s', (string) $this->get('/areas/st-albans')->getContent(), $match);
    $graph = collect(json_decode($match[1], true, flags: JSON_THROW_ON_ERROR)['@graph'])->keyBy('@type');

    expect($graph['WebPage']['spatialCoverage'])->toBe(['@type' => 'City', 'name' => 'St Albans', 'containedInPlace' => ['@type' => 'AdministrativeArea', 'name' => 'Hertfordshire']])
        ->and($graph['WebPage']['about']['@id'])->toBe($graph['GeneralContractor']['@id'])
        ->and(collect($graph['BreadcrumbList']['itemListElement'])->pluck('name')->all())->toBe(['Home', 'Areas we cover', 'Hertfordshire', 'St Albans']);
});

test('area hero images follow the same rules as service images', function () {
    Storage::fake('public');
    $file = fn () => makeTestPng(1600, 1200, [120, 120, 120], ['x' => 0, 'y' => 0, 'width' => 1600, 'height' => 1200]);

    expect(fn () => $this->town->attachHeroImage($file(), '', 'Street of Victorian terraces'))->toThrow(InvalidArgumentException::class)
        ->and(fn () => $this->town->attachHeroImage($file(), 'Licensed stock', 'Our extension in St Albans'))->toThrow(InvalidArgumentException::class);

    $media = $this->town->attachHeroImage($file(), 'Licensed stock', 'Street of Victorian terraces');
    $hero = areaProps('st-albans')['hero'];

    expect($hero['image']['alt'])->toBe('Street of Victorian terraces')
        ->and(OwnershipWording::claimsOwnership($hero['image']['alt']))->toBeFalse()
        ->and($hero['image']['phoneSrcset'])->not->toContain('960w');

    $media->setCustomProperty('alt', 'A loft we built in St Albans')->save();
    expect(areaProps('st-albans')['hero']['image'])->toBeNull();
});

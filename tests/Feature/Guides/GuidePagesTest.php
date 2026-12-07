<?php

use App\Enums\EstimatorUnit;
use App\Enums\NavigationLinkType;
use App\Enums\NavigationLocation;
use App\Models\Area;
use App\Models\EstimatorRule;
use App\Models\Faq;
use App\Models\Guide;
use App\Models\NavigationItem;
use App\Models\Service;
use App\Models\TeamMember;
use App\Settings\CompanySettings;
use App\Settings\DraftSettings;
use App\Settings\SiteSettings;
use Database\Seeders\AreasContentSeeder;
use Database\Seeders\GuidesContentSeeder;
use Database\Seeders\ServicesContentSeeder;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    config(['app.url' => 'https://soltabuilders.co.uk', 'solta.show_demo_data' => false]);
    $this->seed(GuidesContentSeeder::class);
});

function guideEstimator(bool $on): void
{
    app(SiteSettings::class)->fill(['estimator_enabled' => $on])->save();
}

test('the guides index and menu link appear only once a guide is published', function () {
    Guide::factory()->unpublished()->create();
    Guide::factory()->create(['is_demo' => true]);
    NavigationItem::query()->create([
        'location' => NavigationLocation::Footer, 'label' => 'Guides',
        'link_type' => NavigationLinkType::Route, 'route_name' => 'guides.index', 'sort_order' => 0,
    ]);

    $this->get('/guides')->assertNotFound();
    expect(NavigationItem::query()->sole()->href())->toBeNull();

    Guide::factory()->create();

    $this->get('/guides')->assertOk();
    expect(NavigationItem::query()->sole()->href())->toBe('/guides');
});

test('the index lists published guides and filters them by type through the URL', function () {
    Guide::factory()->create(['title' => 'Extension costs', 'sort_order' => 0]);
    Guide::factory()->planning()->create(['title' => 'Planning a loft', 'sort_order' => 1]);
    Guide::factory()->unpublished()->create(['title' => 'Not yet']);

    $this->get('/guides')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
        ->component('guides/index')
        ->where('sections.0.type', 'hero')
        ->where('guides.0.title', 'Extension costs')
        ->where('guides.0.typeLabel', 'Cost guide')
        ->where('guides.1.title', 'Planning a loft')
        ->has('guides', 2)
        ->has('types', 2)
        ->where('type', null)
        ->where('seo.canonical', 'https://soltabuilders.co.uk/guides'));

    $this->get('/guides?type=planning')->assertInertia(fn (AssertableInertia $page) => $page
        ->where('type', 'planning')
        ->has('guides', 1)
        ->where('guides.0.title', 'Planning a loft')
        ->where('seo.canonical', 'https://soltabuilders.co.uk/guides'));

    // Unknown values are ignored.
    $this->get('/guides?type=nonsense')->assertInertia(fn (AssertableInertia $page) => $page->where('type', null)->has('guides', 2));
});

test('type filters are not offered when every guide is the same type', function () {
    Guide::factory()->count(2)->create();

    $this->get('/guides')->assertInertia(fn (AssertableInertia $page) => $page->has('types', 0));
});

test('a guide page has a contents list, reading time, review date, consented author, FAQs and structured data', function () {
    $author = TeamMember::factory()->create(['name' => 'Sam Example', 'role' => 'Site manager']);
    $service = Service::factory()->create(['name' => 'House Extensions', 'slug' => 'house-extensions']);
    $guide = Guide::factory()->create([
        'title' => 'What an extension costs',
        'slug' => 'extension-costs',
        'author_id' => $author->id,
        'last_reviewed_on' => '2026-11-02',
    ]);
    $guide->services()->attach($service);
    Faq::query()->create(['faqable_type' => 'guide', 'faqable_id' => $guide->id, 'question' => 'Is VAT included?', 'answer' => 'It depends.', 'is_published' => true, 'sort_order' => 0]);

    $response = $this->get('/guides/extension-costs')->assertOk();

    $response->assertInertia(fn (AssertableInertia $page) => $page
        ->component('guides/show')
        ->where('guide.title', 'What an extension costs')
        ->has('guide.contents', 3)
        ->where('guide.contents.0.text', 'What affects the cost')
        ->where('guide.readingTime', fn (string $label) => str_ends_with($label, 'minute read'))
        ->where('guide.lastReviewed', '2 November 2026')
        ->where('guide.author', 'Written by Sam Example, Site manager')
        ->where('guide.faqs.0.question', 'Is VAT included?')
        ->where('guide.services.0.label', 'House Extensions')
        ->where('guide.cta.href', '/quote?service='.$service->id)
        ->where('guide.breadcrumbs.1.href', '/guides'));

    $graph = collect($response->viewData('jsonLd')['@graph']);
    $article = $graph->firstWhere('@type', 'Article');

    expect($article['headline'])->toBe('What an extension costs')
        ->and($article['lastReviewed'])->toBe('2026-11-02')
        ->and($article['author'])->toMatchArray(['@type' => 'Person', 'name' => 'Sam Example'])
        ->and($graph->pluck('@type')->all())->toContain('FAQPage', 'BreadcrumbList', 'GeneralContractor');
});

test('an author without publishing consent is not named; the company is the author instead', function () {
    $guide = Guide::factory()->create(['slug' => 'no-consent', 'author_id' => TeamMember::factory()->withoutConsent()->create()->id]);

    $response = $this->get('/guides/no-consent')->assertInertia(fn (AssertableInertia $page) => $page->where('guide.author', null));

    expect(collect($response->viewData('jsonLd')['@graph'])->firstWhere('@type', 'Article')['author'])
        ->toBe(['@id' => 'https://soltabuilders.co.uk/#organisation']);
});

test('cost guides show live estimator rates only while the estimator is on', function () {
    $service = Service::factory()->create(['name' => 'House Extensions']);
    EstimatorRule::factory()->for($service)->create([
        'unit' => EstimatorUnit::SquareMetre, 'rate_low' => 1800, 'rate_high' => 2600, 'minimum_charge' => 20000, 'prices_include_vat' => false,
    ]);
    app(CompanySettings::class)->fill(['vat_registered' => true])->save();
    Guide::factory()->create(['slug' => 'extension-costs'])->services()->attach($service);

    guideEstimator(false);
    $this->get('/guides/extension-costs')->assertInertia(fn (AssertableInertia $page) => $page
        ->has('guide.costs', 0)
        ->where('guide.costNote', null));

    guideEstimator(true);
    $this->get('/guides/extension-costs')->assertInertia(fn (AssertableInertia $page) => $page
        ->has('guide.costs', 1)
        ->where('guide.costs.0.service', 'House Extensions')
        // VAT added, as the company charges it on top of these rates.
        ->where('guide.costs.0.display', '£2,160 to £3,120 per m²')
        ->where('guide.costs.0.note', 'Minimum charge £24,000. Including VAT at 20%.')
        ->where('guide.costNote', app(SiteSettings::class)->estimator_disclaimer));
});

test('planning guides carry the planning disclaimer; cost guides do not', function () {
    Guide::factory()->planning()->create(['slug' => 'planning']);
    Guide::factory()->create(['slug' => 'costs']);

    $this->get('/guides/planning')->assertInertia(fn (AssertableInertia $page) => $page
        ->where('guide.disclaimer', DraftSettings::GUIDES['guides_planning_disclaimer'])
        ->has('guide.costs', 0));
    $this->get('/guides/costs')->assertInertia(fn (AssertableInertia $page) => $page->where('guide.disclaimer', null));
});

test('unpublished and demo guides return 404 unless demo data is shown', function () {
    Guide::factory()->unpublished()->create(['slug' => 'draft']);
    Guide::factory()->create(['slug' => 'demo', 'is_demo' => true]);

    $this->get('/guides/draft')->assertNotFound();
    $this->get('/guides/demo')->assertNotFound();

    config(['solta.show_demo_data' => true]);

    $this->get('/guides/demo')->assertOk();
});

test('changing a guide’s slug redirects the old address', function () {
    $guide = Guide::factory()->create(['slug' => 'old-address']);
    $guide->update(['slug' => 'new-address']);

    $this->get('/guides/old-address')->assertRedirect('https://soltabuilders.co.uk/guides/new-address');
});

test('service and area pages list their linked guides, and hide the strip when there are none', function () {
    $this->seed([ServicesContentSeeder::class, AreasContentSeeder::class]);
    $service = Service::factory()->create(['slug' => 'house-extensions']);
    $other = Service::factory()->create(['slug' => 'loft-conversions']);
    $area = Area::factory()->create(['slug' => 'luton', 'show_page' => true]);
    $guide = Guide::factory()->create(['title' => 'Extension costs']);
    $guide->services()->attach($service);
    $guide->areas()->attach($area);
    Guide::factory()->unpublished()->create()->services()->attach($service);

    $guidesSection = fn (string $url) => collect($this->get($url)->assertOk()->viewData('page')['props']['sections'])->firstWhere('type', 'guides');

    expect($guidesSection('/services/house-extensions'))
        ->toMatchArray(['allHref' => '/guides'])
        ->and($guidesSection('/services/house-extensions')['guides'])->toHaveCount(1)
        ->and($guidesSection('/services/house-extensions')['guides'][0]['title'])->toBe('Extension costs')
        ->and($guidesSection('/services/loft-conversions'))->toBeNull()
        ->and($guidesSection('/areas/luton')['guides'][0]['title'])->toBe('Extension costs');
});

test('the sitemap lists real published guides and the index, never demo or unpublished ones', function () {
    Guide::factory()->create(['slug' => 'real-guide']);
    Guide::factory()->unpublished()->create(['slug' => 'draft-guide']);
    config(['solta.show_demo_data' => true]);
    Guide::factory()->create(['slug' => 'demo-guide', 'is_demo' => true]);

    $locations = sitemapLocations($this->get('/sitemap.xml')->getContent());

    expect($locations)->toContain('https://soltabuilders.co.uk/guides', 'https://soltabuilders.co.uk/guides/real-guide')
        ->not->toContain('https://soltabuilders.co.uk/guides/draft-guide', 'https://soltabuilders.co.uk/guides/demo-guide');
});

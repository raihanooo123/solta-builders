<?php

use App\Enums\PageSectionType;
use App\Enums\PageType;
use App\Models\Area;
use App\Models\EstimatorRule;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Settings\SiteSettings;
use Database\Seeders\AreasContentSeeder;
use Database\Seeders\HomeContentSeeder;
use Database\Seeders\ServicesContentSeeder;

beforeEach(function () {
    config(['app.url' => 'https://soltabuilders.co.uk', 'solta.show_demo_data' => false]);
});

test('in production robots.txt allows crawling except private paths, and links the sitemap', function () {
    app()['env'] = 'production';

    $response = $this->get('/robots.txt')->assertOk()->assertHeader('Content-Type', 'text/plain; charset=UTF-8');

    expect($response->getContent())->toBe(implode("\n", [
        'User-agent: *',
        'Disallow: /admin',
        'Disallow: /livewire',
        'Disallow: /quote/thanks',
        'Disallow: /_design',
        '',
        'Sitemap: https://soltabuilders.co.uk/sitemap.xml',
    ])."\n");
    expect($response->headers->has('X-Robots-Tag'))->toBeFalse();
});

test('outside production robots.txt blocks everything and every response is noindex', function (string $environment) {
    app()['env'] = $environment;

    expect($this->get('/robots.txt')->getContent())->toContain("User-agent: *\nDisallow: /\n");

    foreach (['/', '/robots.txt', '/sitemap.xml', '/no-such-page'] as $url) {
        expect($this->get($url)->headers->get('X-Robots-Tag'))->toBe('noindex, nofollow', $url);
    }
})->with(['staging', 'local']);

test('production pages are not sent a noindex header', function () {
    app()['env'] = 'production';

    expect($this->get('/')->assertOk()->headers->has('X-Robots-Tag'))->toBeFalse();
});

test('there is no static robots.txt to override the generated one', function () {
    expect(file_exists(public_path('robots.txt')))->toBeFalse();
});

test('the sitemap lists public pages with their last change', function () {
    $this->seed([HomeContentSeeder::class, ServicesContentSeeder::class, AreasContentSeeder::class]);
    $this->travelTo('2026-11-02 10:00');
    $service = Service::factory()->create(['slug' => 'loft-conversions']);
    $area = Area::factory()->create(['slug' => 'luton', 'show_page' => true]);
    $page = Page::factory()->create(['slug' => 'privacy-notice', 'type' => PageType::Legal]);
    $this->travelBack();

    $response = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
    $xml = (string) $response->getContent();

    expect(sitemapLocations($xml))->toBe([
        'https://soltabuilders.co.uk/',
        'https://soltabuilders.co.uk/services',
        'https://soltabuilders.co.uk/services/loft-conversions',
        'https://soltabuilders.co.uk/areas',
        'https://soltabuilders.co.uk/areas/luton',
        'https://soltabuilders.co.uk/quote',
        'https://soltabuilders.co.uk/contact',
        'https://soltabuilders.co.uk/privacy-notice',
    ])->and($xml)->toContain('<lastmod>2026-11-02T10:00:00+00:00</lastmod>');

    expect([$service, $area, $page])->each->not->toBeNull();
});

test('the sitemap leaves out unpublished, hidden, noindex, re-canonicalised and demo records', function () {
    config(['solta.show_demo_data' => true]); // demo content is visible, yet never listed

    Service::factory()->unpublished()->create(['slug' => 'unpublished']);
    Service::factory()->for(ServiceCategory::factory()->create(['is_published' => false]), 'category')->create(['slug' => 'hidden-category']);
    Service::factory()->create(['slug' => 'demo', 'is_demo' => true]);
    Service::factory()->create(['slug' => 'noindex'])->seoMeta()->create(['noindex' => true]);
    Service::factory()->create(['slug' => 'duplicate'])->seoMeta()->create(['canonical_url' => 'https://soltabuilders.co.uk/services/original']);
    Service::factory()->create(['slug' => 'self-canonical'])->seoMeta()->create(['canonical_url' => 'https://soltabuilders.co.uk/services/self-canonical']);
    Area::factory()->create(['slug' => 'no-page', 'show_page' => false]);
    Page::factory()->create(['slug' => 'draft-terms', 'is_published' => false]);
    Page::factory()->create(['slug' => 'demo-page', 'is_demo' => true]);

    $locations = sitemapLocations((string) $this->get('/sitemap.xml')->getContent());

    expect($locations)->toContain('https://soltabuilders.co.uk/services/self-canonical');

    foreach (['unpublished', 'hidden-category', 'demo', 'noindex', 'duplicate'] as $slug) {
        expect($locations)->not->toContain("https://soltabuilders.co.uk/services/{$slug}");
    }

    expect($locations)
        ->not->toContain('https://soltabuilders.co.uk/areas/no-page')
        ->not->toContain('https://soltabuilders.co.uk/draft-terms')
        ->not->toContain('https://soltabuilders.co.uk/demo-page');
});

test('an index page marked noindex is left out', function () {
    $this->seed(ServicesContentSeeder::class);
    PageSection::query()->where('page', 'services')->where('type', PageSectionType::Hero)->firstOrFail()->seoMeta()->create(['noindex' => true]);

    expect(sitemapLocations((string) $this->get('/sitemap.xml')->getContent()))->not->toContain('https://soltabuilders.co.uk/services');
});

test('the estimate page is listed only while the estimator is on', function () {
    EstimatorRule::factory()->create();
    $url = 'https://soltabuilders.co.uk/estimate';

    expect(sitemapLocations((string) $this->get('/sitemap.xml')->getContent()))->not->toContain($url);

    app(SiteSettings::class)->fill(['estimator_enabled' => true])->save();

    expect(sitemapLocations((string) $this->get('/sitemap.xml')->getContent()))->toContain($url);
});

test('the cached sitemap is rebuilt when content changes', function () {
    $this->get('/sitemap.xml');

    Service::factory()->create(['slug' => 'new-service']);

    expect(sitemapLocations((string) $this->get('/sitemap.xml')->getContent()))->toContain('https://soltabuilders.co.uk/services/new-service');
});

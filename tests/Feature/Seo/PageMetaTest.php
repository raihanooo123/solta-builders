<?php

use App\Jobs\GenerateLogoVariants;
use App\Models\Area;
use App\Models\Brand;
use App\Models\Page;
use App\Models\Service;
use App\Settings\SiteSettings;
use App\Support\PublicCache;
use App\Support\Seo\ShareImage;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    config(['app.url' => 'https://soltabuilders.co.uk']);
    Storage::fake('public');
});

/**
 * Every public, indexable page of a fully seeded site (from the sitemap).
 *
 * @return list<string> paths
 */
function seededPublicPaths(): array
{
    Queue::fake([GenerateLogoVariants::class]);
    config(['solta.show_demo_data' => true]);
    test()->seed(DatabaseSeeder::class);

    app(SiteSettings::class)->fill(['estimator_enabled' => true, 'home_description' => 'Builders in Luton covering London and the Home Counties.'])->save();
    Page::query()->update(['is_published' => true, 'body' => 'Final wording.']);
    Area::query()->where('type', 'town')->limit(3)->update(['show_page' => true]);
    PublicCache::flush();

    // Demo records are never in the sitemap; list their pages too.
    $paths = array_map(fn (string $url): string => (string) parse_url($url, PHP_URL_PATH), sitemapLocations((string) test()->get('/sitemap.xml')->getContent()));

    foreach (Service::query()->published()->pluck('slug') as $slug) {
        $paths[] = "/services/{$slug}";
    }

    return array_values(array_unique($paths));
}

test('every public page has a unique title and description, and a clean canonical link', function () {
    $paths = seededPublicPaths();
    expect(count($paths))->toBeGreaterThan(10);

    $titles = [];
    $descriptions = [];

    foreach ($paths as $path) {
        $seo = null;
        $this->get($path.'?utm_source=newsletter&gclid=abc')
            ->assertOk()
            ->assertInertia(function (AssertableInertia $page) use (&$seo) {
                $seo = $page->toArray()['props']['seo'];
            });

        expect($seo['title'])->not->toBeEmpty("{$path}: no title")
            ->and($seo['description'])->not->toBeEmpty("{$path}: no meta description")
            ->and($seo['canonical'])->toBe('https://soltabuilders.co.uk'.($path === '/' ? '/' : $path), "{$path}: canonical")
            ->and($seo['noindex'])->toBeFalse("{$path}: noindex");

        $titles[$path] = $seo['title'];
        $descriptions[$path] = $seo['description'];
    }

    expect(array_diff_key($titles, array_unique($titles)))->toBe([], 'Duplicate titles')
        ->and(array_diff_key($descriptions, array_unique($descriptions)))->toBe([], 'Duplicate descriptions');
});

test('pages share the site name, locale and share image for the social tags', function () {
    $brand = Brand::current();
    $brand->save();
    $brand->addMedia(UploadedFile::fake()->image('share.jpg', 1200, 630))->toMediaCollection(Brand::SHARE_IMAGE_GENERATED);

    $this->get('/')->assertInertia(fn (AssertableInertia $page) => $page
        ->where('site.siteName', 'Solta Builders')
        ->where('site.locale', 'en_GB')
        ->where('site.image.width', 1200)
        ->where('site.image.height', 630)
        ->where('site.image.alt', 'Solta Builders logo')
        ->where('site.image.url', fn (string $url) => str_ends_with($url, '/share-image.jpg') || str_ends_with($url, '/share.jpg'))
        ->where('site.analytics', null));
});

test('the server-rendered head has the sharing tags (fallback when SSR is unavailable)', function () {
    $brand = Brand::current();
    $brand->save();
    $brand->addMedia(UploadedFile::fake()->image('share.jpg', 1200, 630))->toMediaCollection(Brand::SHARE_IMAGE_GENERATED);
    app(SiteSettings::class)->fill(['home_title' => 'Builders in Luton | Solta Builders', 'home_description' => 'Extensions and renovations.'])->save();

    $html = (string) $this->get('/')->getContent();

    expect($html)
        ->toContain('<meta property="og:type" content="website" inertia="og:type">')
        ->toContain('<meta property="og:site_name" content="Solta Builders" inertia="og:site_name">')
        ->toContain('<meta property="og:locale" content="en_GB" inertia="og:locale">')
        ->toContain('<meta property="og:url" content="https://soltabuilders.co.uk/" inertia="og:url">')
        ->toContain('<meta property="og:title" content="Builders in Luton | Solta Builders" inertia="og:title">')
        ->toContain('<meta property="og:description" content="Extensions and renovations." inertia="og:description">')
        ->toMatch('#<meta property="og:image" content="[^"]+share\.jpg" inertia="og:image">#')
        ->toContain('<meta property="og:image:width" content="1200" inertia="og:image:width">')
        ->toContain('<meta name="twitter:card" content="summary_large_image" inertia="twitter:card">');
});

test('without any share image the card is the small summary', function () {
    expect((string) $this->get('/')->getContent())
        ->not->toContain('og:image')
        ->toContain('<meta name="twitter:card" content="summary" inertia="twitter:card">');
});

test('a service with a hero image uses it as its share image', function () {
    $service = Service::factory()->create(['slug' => 'loft-conversions']);
    $service->attachHeroImage(makeTestPng(1600, 1000, [120, 120, 120], ['x' => 0, 'y' => 0, 'width' => 1600, 'height' => 1000]), 'Licensed from Example Stock', 'Dormer loft conversion');

    $this->get('/services/loft-conversions')->assertInertia(fn (AssertableInertia $page) => $page
        ->where('seo.image.alt', 'Dormer loft conversion')
        ->where('seo.image.width', 1200)
        ->where('seo.image.url', fn (string $url) => str_contains($url, '-og.jpg')));
});

test('an uploaded share image replaces the generated one, cropped to 1200 by 630', function () {
    $brand = Brand::current();
    $brand->save();
    $brand->addMedia(UploadedFile::fake()->image('generated.jpg', 1200, 630))->toMediaCollection(Brand::SHARE_IMAGE_GENERATED);
    $brand->addMedia(UploadedFile::fake()->image('team.png', 2000, 1500))
        ->withCustomProperties(['alt' => 'The Solta Builders team on site'])
        ->toMediaCollection(Brand::SHARE_IMAGE);

    $image = app(ShareImage::class)->current();
    $path = $brand->getFirstMedia(Brand::SHARE_IMAGE)?->getPath('og');

    expect($image?->alt)->toBe('The Solta Builders team on site')
        ->and($image?->url)->toEndWith('team-og.jpg')
        ->and(getimagesize((string) $path))->toMatchArray([0 => 1200, 1 => 630, 'mime' => 'image/jpeg']);
});

test('the analytics script loads in production only, for a valid provider and site ID', function (string $provider, string $siteId, string $expected) {
    app(SiteSettings::class)->fill(['analytics_provider' => $provider, 'analytics_site_id' => $siteId])->save();

    expect((string) $this->get('/')->getContent())->not->toContain($expected);

    app()['env'] = 'production';
    PublicCache::flush();

    $response = $this->get('/');
    expect((string) $response->getContent())->toContain($expected);
    $response->assertInertia(fn (AssertableInertia $page) => $page->where('site.analytics', $provider));
})->with([
    'Plausible' => ['plausible', 'soltabuilders.co.uk', '<script defer src="https://plausible.io/js/script.js" data-domain="soltabuilders.co.uk"></script>'],
    'Fathom' => ['fathom', 'ABCDEFGH', '<script defer src="https://cdn.usefathom.com/script.js" data-site="ABCDEFGH" data-spa="auto"></script>'],
]);

test('analytics stay off with a missing or invalid site ID', function (?string $provider, ?string $siteId) {
    app()['env'] = 'production';
    app(SiteSettings::class)->fill(['analytics_provider' => $provider, 'analytics_site_id' => $siteId])->save();

    expect((string) $this->get('/')->getContent())->not->toContain('plausible.io')->not->toContain('usefathom.com');
})->with([
    'nothing set' => [null, null],
    'no site ID' => ['plausible', null],
    'no provider' => [null, 'soltabuilders.co.uk'],
    'unknown provider' => ['matomo', 'soltabuilders.co.uk'],
    'Plausible with a URL' => ['plausible', 'https://soltabuilders.co.uk/"><script>'],
    'Fathom with a domain' => ['fathom', 'soltabuilders.co.uk'],
]);

<?php

use App\Enums\PageSectionType;
use App\Models\Area;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\Project;
use App\Models\Service;
use App\Settings\SiteSettings;
use App\Support\OwnershipWording;
use App\Support\PublicCache;
use Database\Seeders\AreasContentSeeder;
use Database\Seeders\ContactContentSeeder;
use Database\Seeders\HomeContentSeeder;
use Database\Seeders\NavigationSeeder;
use Database\Seeders\PageSeeder;
use Database\Seeders\ServicesContentSeeder;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\Process\Process;

/*
| Renders pages through the built SSR bundle (bootstrap/ssr/app.js), as in
| production. Run with `composer run test:ssr`, which builds the bundle first.
| SSR errors throw (no silent fallback to client rendering), so any
| browser-only code in a component fails here.
*/

const SSR_URL = 'http://127.0.0.1:13714';

beforeAll(function () {
    $bundle = dirname(__DIR__, 3).'/bootstrap/ssr/app.js';

    if (! is_file($bundle)) {
        throw new RuntimeException('SSR bundle missing. Run `composer run test:ssr` (or `npm run build:ssr`) first.');
    }

    if (@file_get_contents(SSR_URL.'/health') !== false) {
        throw new RuntimeException('Something is already listening on port 13714. Stop it so this test renders with the freshly built bundle.');
    }

    $GLOBALS['ssrServer'] = new Process(['node', $bundle]);
    $GLOBALS['ssrServer']->start();

    for ($i = 0; $i < 50 && @file_get_contents(SSR_URL.'/health') === false; $i++) {
        usleep(100_000);
    }

    if (@file_get_contents(SSR_URL.'/health') === false) {
        throw new RuntimeException("The SSR server did not start:\n".$GLOBALS['ssrServer']->getErrorOutput());
    }
});

afterAll(function () {
    ($GLOBALS['ssrServer'] ?? null)?->stop();
});

beforeEach(function () {
    config([
        'inertia.ssr.enabled' => true,
        'inertia.ssr.url' => SSR_URL,
        'inertia.ssr.throw_on_error' => true,
    ]);
    // Always use the built bundle, even if a Vite dev server is running.
    Vite::useHotFile(storage_path('framework/testing-no-vite.hot'));
    Http::allowStrayRequests();

    $this->seed([PageSeeder::class, NavigationSeeder::class, HomeContentSeeder::class, ServicesContentSeeder::class, AreasContentSeeder::class, ContactContentSeeder::class]);
})->group('ssr');

test('the home page is rendered on the server with its H1 in the HTML', function () {
    $html = (string) $this->get('/')->assertOk()->getContent();
    $heading = PageSection::query()->where('type', PageSectionType::Hero)->value('heading');

    expect($html)
        ->toMatch('#<h1[^>]*id="hero-heading"[^>]*>'.preg_quote(e((string) $heading), '#').'</h1>#')
        ->toContain('<main id="main"')
        ->toContain('Skip to main content')
        ->and(substr_count($html, '<title'))->toBe(1)
        ->and(substr_count($html, 'rel="canonical"'))->toBe(1);
})->group('ssr');

test('every public page renders on the server without browser-only errors', function (string $url) {
    $html = (string) $this->get($url)->assertOk()->getContent();

    expect($html)->toContain('<main id="main"')->toMatch('#<h1[^>]*>#');
})->with([
    'home' => '/',
    'services' => '/services',
    'service' => fn () => '/services/'.Service::factory()->create()->slug,
    'services, hero switched off' => function () {
        PageSection::query()->where('page', 'services')->where('type', PageSectionType::Hero)->update(['is_enabled' => false]);

        return '/services';
    },
    'areas' => '/areas',
    'area' => fn () => '/areas/'.Area::factory()->create(['show_page' => true, 'intro' => 'Intro', 'body' => 'Main text'])->slug,
    'projects' => '/projects',
    'project' => fn () => '/projects/'.Project::factory()->create()->slug,
    'quote' => '/quote',
    'contact' => '/contact',
    'page' => fn () => '/'.Page::factory()->create()->slug,
    'legal page with contents' => fn () => '/'.Page::factory()->create(['type' => 'legal', 'last_reviewed_on' => '2026-11-20', 'body' => "# One\n\nA\n\n# Two\n\nB\n\n# Three\n\nC"])->slug,
])->group('ssr');

test('the 404 page renders on the server inside the layout', function () {
    $html = (string) $this->get('/no/such/page')->assertNotFound()->getContent();

    expect($html)->toContain('<main id="main"')->toMatch('#<h1[^>]*>Page not found</h1>#')->toContain('content="noindex"');
})->group('ssr');

test('sharing tags are rendered once each on the server', function () {
    $html = (string) $this->get('/')->assertOk()->getContent();

    foreach (['property="og:type"', 'property="og:site_name"', 'property="og:locale"', 'property="og:url"', 'property="og:title"', 'name="twitter:card"'] as $tag) {
        expect(substr_count($html, $tag))->toBe(1, $tag);
    }
})->group('ssr');

test('the cookie banner is never in the server HTML (it depends on a browser cookie)', function () {
    app(SiteSettings::class)->fill(['attribution_consent_enabled' => true])->save();
    PublicCache::flush();

    // (The wording itself is in the page data, so look for the banner's markup.)
    expect((string) $this->get('/')->assertOk()->getContent())->not->toMatch('#<h2[^>]*>'.preg_quote(__('site.consent.heading'), '#').'</h2>#');
})->group('ssr');

test('the design preview renders on the server locally', function () {
    app()['env'] = 'local';

    expect((string) $this->get('/_design')->assertOk()->getContent())->toContain('<main id="main"');
})->group('ssr');

test('a hero image that is not our own work never has ownership wording in the rendered HTML', function () {
    Storage::fake('public');
    $service = Service::factory()->create(['slug' => 'loft-conversions', 'intro' => 'Intro', 'body' => 'Main text']);
    $media = $service->attachHeroImage(
        makeTestPng(800, 600, [120, 120, 120], ['x' => 0, 'y' => 0, 'width' => 800, 'height' => 600]),
        'Licensed from Example Stock',
        'Dormer loft conversion on a semi-detached house',
        caption: 'Example of a rear dormer',
    );

    $html = (string) $this->get('/services/loft-conversions')->assertOk()->getContent();
    preg_match('#<figure[^>]*>.*?</figure>#s', $html, $figure);

    expect($figure[0] ?? '')->toContain('alt="Dormer loft conversion on a semi-detached house"')
        ->toContain('Example of a rear dormer')
        ->and(OwnershipWording::claimsOwnership(strip_tags($figure[0] ?? '').' '.($figure[0] ?? '')))->toBeFalse();

    // Edited afterwards to claim the work: the server withholds the image and caption.
    $media->setCustomProperty('alt', 'Our dormer loft conversion')->setCustomProperty('caption', 'One of ours')->save();
    PublicCache::flush();

    $html = (string) $this->get('/services/loft-conversions')->assertOk()->getContent();
    expect($html)->not->toContain('<figure')->not->toContain('Our dormer loft conversion')->not->toContain('One of ours');
})->group('ssr');

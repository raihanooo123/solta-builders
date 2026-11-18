<?php

use App\Enums\PageSectionType;
use App\Models\Area;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\Project;
use App\Models\Service;
use Database\Seeders\HomeContentSeeder;
use Database\Seeders\NavigationSeeder;
use Database\Seeders\PageSeeder;
use Illuminate\Support\Facades\Http;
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

    $this->seed([PageSeeder::class, NavigationSeeder::class, HomeContentSeeder::class]);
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
    'areas' => '/areas',
    'area' => fn () => '/areas/'.Area::factory()->create(['show_page' => true])->slug,
    'projects' => '/projects',
    'project' => fn () => '/projects/'.Project::factory()->create()->slug,
    'quote' => '/quote',
    'contact' => '/contact',
    'page' => fn () => '/'.Page::factory()->create()->slug,
])->group('ssr');

test('the design preview renders on the server locally', function () {
    app()['env'] = 'local';

    expect((string) $this->get('/_design')->assertOk()->getContent())->toContain('<main id="main"');
})->group('ssr');

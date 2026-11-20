<?php

use App\Http\Middleware\PlaceholderPage;
use App\Models\Area;
use App\Models\Page;
use App\Models\Project;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;

/**
 * Every route behind the placeholder middleware, with a public record bound
 * to each parameter. A new placeholder route with an unknown parameter fails
 * here until a fixture is added.
 *
 * @return array<string, string>
 */
function placeholderUrls(): array
{
    $fixtures = [
        'service' => fn () => Service::factory()->create()->slug,
        'area' => fn () => Area::factory()->create(['show_page' => true])->slug,
        'project' => fn () => Project::factory()->create()->slug,
        'page' => fn () => Page::factory()->create()->slug,
    ];

    $urls = [];

    foreach (Route::getRoutes()->getRoutes() as $route) {
        /** @var RoutingRoute $route */
        if (! in_array(PlaceholderPage::class, $route->gatherMiddleware(), true)) {
            continue;
        }

        $parameters = [];
        foreach ($route->parameterNames() as $name) {
            expect(array_key_exists($name, $fixtures))->toBeTrue("Add a fixture for placeholder route parameter [{$name}].");
            $parameters[$name] = $fixtures[$name]();
        }

        $urls[(string) $route->getName()] = route((string) $route->getName(), $parameters, absolute: false);
    }

    return $urls;
}

test('no placeholder routes remain: every page the menus link to is built', function () {
    expect(placeholderUrls())->toBe([]);
});

test('no placeholder page is reachable in production', function () {
    $urls = placeholderUrls();

    if ($urls === []) {
        $this->markTestSkipped('No placeholder routes at present (this guards any added later).');
    }

    app()['env'] = 'production';

    foreach ($urls as $name => $url) {
        expect($this->get($url)->status())->toBe(404, "Placeholder [{$name}] at {$url} is reachable in production.");
    }
});

test('placeholder pages render outside production and are never indexed', function () {
    if (placeholderUrls() === []) {
        $this->markTestSkipped('No placeholder routes at present (this guards any added later).');
    }

    foreach (placeholderUrls() as $name => $url) {
        $response = $this->get($url);

        expect($response->status())->toBe(200, "Placeholder [{$name}] at {$url} did not render.");
        expect($response->headers->get('X-Robots-Tag'))->toBe('noindex, nofollow');
        $response->assertInertia(fn ($page) => $page->component('placeholder')->has('title'));
    }
});

test('placeholders only show records that would be public', function (Closure $url) {
    $this->get($url())->assertNotFound();
})->with([
    'unpublished project' => fn () => '/projects/'.Project::factory()->create(['is_published' => false])->slug,
]);

test('the root page route does not swallow other routes', function () {
    $this->get('/up')->assertOk();
    $this->get('/admin/login')->assertOk();
    $this->get('/admin')->assertRedirect();
});

test('the sitemap leaves out placeholder routes', function () {
    $placeholders = array_map(fn (string $path): string => rtrim((string) config('app.url'), '/').$path, placeholderUrls());

    $locations = sitemapLocations($this->get('/sitemap.xml')->assertOk()->getContent());

    expect($locations)->not->toBeEmpty()
        ->and(array_intersect($locations, $placeholders))->toBe([]);

    foreach ($locations as $location) {
        $route = Route::getRoutes()->match(Request::create($location));
        expect($route->gatherMiddleware())->not->toContain(PlaceholderPage::class);
    }
});

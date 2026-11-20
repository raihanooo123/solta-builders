<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Models\Service;
use Database\Seeders\NavigationSeeder;
use Database\Seeders\PageSeeder;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia;

test('an unknown URL renders the styled 404 inside the site layout', function () {
    $this->seed([PageSeeder::class, NavigationSeeder::class]);

    $this->get('/no/such/page')
        ->assertNotFound()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('error')
            ->where('status', 404)
            ->where('seo.noindex', true)
            ->where('seo.title', 'Page not found | Solta Builders')
            ->has('navigation.header')
            ->has('company.legalName'));
});

test('a 404 from a controller or a missing record uses the same page', function (string $url) {
    $this->get($url)->assertNotFound()->assertInertia(fn (AssertableInertia $page) => $page->component('error')->where('status', 404));
})->with([
    'missing service' => '/services/missing',
    'unpublished service' => fn () => '/services/'.Service::factory()->unpublished()->create()->slug,
    'estimator switched off' => '/estimate',
]);

test('the error page is also returned to Inertia visits', function () {
    $this->get('/missing', ['X-Inertia' => 'true', 'X-Inertia-Version' => app(HandleInertiaRequests::class)->version(request()) ?? ''])
        ->assertNotFound()
        ->assertJsonPath('component', 'error');
});

test('JSON requests and the admin keep the framework responses', function () {
    $this->getJson('/no/such/page')->assertNotFound()->assertJsonStructure(['message']);

    expect((string) $this->get('/admin/no-such-page')->assertNotFound()->getContent())->not->toContain('"component":"error"');
});

test('a server error shows the self-contained page, without debug details', function () {
    config(['app.debug' => false]);
    Route::get('_test/boom', fn () => throw new RuntimeException('Database password is hunter2'))->middleware('web');

    $response = $this->get('/_test/boom')->assertStatus(500);

    expect((string) $response->getContent())
        ->toContain('Something went wrong')
        ->toContain('Error 500')
        ->toContain('<meta name="robots" content="noindex">')
        ->not->toContain('hunter2')
        ->not->toContain('<script');
});

test('with debug on, server errors keep the framework debug page', function () {
    config(['app.debug' => true]);
    Route::get('_test/boom', fn () => throw new RuntimeException('Visible while debugging'))->middleware('web');

    expect((string) $this->get('/_test/boom')->assertStatus(500)->getContent())
        ->toContain('Visible while debugging')
        // The debug page shows this file's source, so compare with the translated text.
        ->not->toContain(__('site.errors.500.body'));
});

test('maintenance mode shows the 503 page', function () {
    config(['app.debug' => false]);
    Route::get('_test/down', fn () => abort(503))->middleware('web');

    expect((string) $this->get('/_test/down')->assertStatus(503)->getContent())->toContain('Back shortly');
});

test('too many requests renders the styled page and keeps Retry-After', function () {
    for ($i = 0; $i < 30; $i++) {
        $this->postJson('/coverage-check', ['postcode' => 'LU1 1AA']);
    }

    $response = $this->post('/coverage-check', ['postcode' => 'LU1 1AA'], ['Accept' => 'text/html']);

    $response->assertStatus(429)->assertInertia(fn (AssertableInertia $page) => $page->component('error')->where('status', 429));
    expect($response->headers->has('Retry-After'))->toBeTrue();
});

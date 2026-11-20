<?php

use App\Models\Area;
use App\Models\Page;
use App\Models\Redirect;
use App\Models\Service;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    config(['app.url' => 'https://soltabuilders.co.uk']);
});

test('an old URL that would be a 404 is redirected with its status', function (int $status) {
    Redirect::factory()->create(['from_path' => '/old-extensions', 'to_path' => '/services/house-extensions', 'status_code' => $status]);

    $this->get('/old-extensions')->assertStatus($status)->assertRedirect('https://soltabuilders.co.uk/services/house-extensions');
})->with([301, 302]);

test('matching ignores case and a trailing slash, and keeps the query string', function () {
    Redirect::factory()->create(['from_path' => '/Our-Work', 'to_path' => '/projects?type=completed']);

    $this->get('/OUR-WORK/?utm_source=flyer&type=all')
        ->assertStatus(301)
        ->assertRedirect('https://soltabuilders.co.uk/projects?type=all&utm_source=flyer');
});

test('redirects work for URLs under a real route whose record no longer exists', function () {
    Redirect::factory()->create(['from_path' => '/services/old-name', 'to_path' => '/services/new-name']);

    $this->get('/services/old-name')->assertRedirect('https://soltabuilders.co.uk/services/new-name');
});

test('real content wins over a redirect from the same path', function () {
    $service = Service::factory()->create(['slug' => 'lofts']);
    Redirect::factory()->create(['from_path' => '/services/lofts', 'to_path' => '/services']);

    $this->get('/services/lofts')->assertOk();
    expect($service->exists)->toBeTrue();
});

test('a gone URL returns the 410 page', function () {
    Redirect::factory()->create(['from_path' => '/old-offer', 'to_path' => null, 'status_code' => 410]);

    $this->get('/old-offer')
        ->assertStatus(410)
        ->assertInertia(fn (AssertableInertia $page) => $page->component('error')->where('status', 410)->where('seo.noindex', true));
});

test('inactive redirects are ignored', function () {
    Redirect::factory()->create(['from_path' => '/old', 'to_path' => '/services', 'is_active' => false]);

    $this->get('/old')->assertNotFound();
});

test('each use is counted without clearing the public cache', function () {
    $redirect = Redirect::factory()->create(['from_path' => '/old', 'to_path' => '/services']);
    $this->travelTo(now()->setTime(9, 30));

    $this->get('/old');
    $this->get('/old');

    expect($redirect->fresh())
        ->hits->toBe(2)
        ->last_hit_at->toDateTimeString()->toBe(now()->toDateTimeString());
});

test('external targets must be https', function () {
    Redirect::factory()->create(['from_path' => '/facebook', 'to_path' => 'https://facebook.com/soltabuilders']);
    $this->get('/facebook')->assertRedirect('https://facebook.com/soltabuilders');

    expect(fn () => Redirect::factory()->create(['from_path' => '/insecure', 'to_path' => 'http://example.com']))
        ->toThrow(ValidationException::class, 'External targets must be full https:// addresses.');
});

test('a redirect to itself is refused', function () {
    expect(fn () => Redirect::factory()->create(['from_path' => '/a', 'to_path' => '/A/']))
        ->toThrow(ValidationException::class, 'A redirect cannot point to itself.');
});

test('a redirect that would loop back through others is refused', function () {
    Redirect::factory()->create(['from_path' => '/b', 'to_path' => '/c']);
    Redirect::factory()->create(['from_path' => '/a', 'to_path' => '/b']);

    expect(fn () => Redirect::factory()->create(['from_path' => '/c', 'to_path' => '/a']))
        ->toThrow(ValidationException::class, 'This would create a redirect loop back to /c.');
});

test('a target that is itself redirected is replaced by the final page', function () {
    Redirect::factory()->create(['from_path' => '/b', 'to_path' => '/c']);

    $redirect = Redirect::factory()->create(['from_path' => '/a', 'to_path' => '/b']);

    expect($redirect->to_path)->toBe('/c');
});

test('existing redirects to a newly redirected path are repointed, so there are no chains', function () {
    $first = Redirect::factory()->create(['from_path' => '/a', 'to_path' => '/b?ref=old']);

    Redirect::factory()->create(['from_path' => '/b', 'to_path' => '/c']);

    expect($first->fresh()->to_path)->toBe('/c?ref=old');
    $this->get('/a')->assertRedirect('https://soltabuilders.co.uk/c?ref=old');
});

test('redirects to a path that becomes gone become gone too', function () {
    $first = Redirect::factory()->create(['from_path' => '/a', 'to_path' => '/b']);

    Redirect::factory()->create(['from_path' => '/b', 'to_path' => null, 'status_code' => 410]);

    expect($first->fresh())->status_code->toBe(410)->to_path->toBeNull();
});

test('a redirect cannot point to a path marked as gone', function () {
    Redirect::factory()->create(['from_path' => '/b', 'to_path' => null, 'status_code' => 410]);

    expect(fn () => Redirect::factory()->create(['from_path' => '/a', 'to_path' => '/b']))
        ->toThrow(ValidationException::class, '/b is marked as gone (410)');
});

test('only 301, 302 and 410 are allowed, and 301/302 need a target', function () {
    expect(fn () => Redirect::factory()->create(['status_code' => 307]))->toThrow(ValidationException::class, 'Use 301')
        ->and(fn () => Redirect::factory()->create(['to_path' => '', 'status_code' => 301]))->toThrow(ValidationException::class, 'needs a target');
});

test('changing a slug redirects the old URL to the new one', function (Closure $make, string $oldPath, string $newPath) {
    $record = $make();
    $record->update(['slug' => 'renamed']);

    $this->get($oldPath)->assertStatus(301)->assertRedirect('https://soltabuilders.co.uk'.$newPath);
})->with([
    'service' => [fn () => Service::factory()->create(['slug' => 'original']), '/services/original', '/services/renamed'],
    'area' => [fn () => Area::factory()->create(['slug' => 'original', 'show_page' => true]), '/areas/original', '/areas/renamed'],
    'page' => [fn () => Page::factory()->create(['slug' => 'original']), '/original', '/renamed'],
]);

test('renaming twice keeps single-hop redirects from both old URLs', function () {
    $service = Service::factory()->create(['slug' => 'one']);
    $service->update(['slug' => 'two']);
    $service->update(['slug' => 'three']);

    expect(Redirect::query()->orderBy('from_path')->pluck('to_path', 'from_path')->all())->toBe([
        '/services/one' => '/services/three',
        '/services/two' => '/services/three',
    ]);
});

test('renaming back removes the redirect away from the restored URL (no loop)', function () {
    $service = Service::factory()->create(['slug' => 'one']);
    $service->update(['slug' => 'two']);
    $service->update(['slug' => 'one']);

    expect(Redirect::query()->pluck('to_path', 'from_path')->all())->toBe(['/services/two' => '/services/one']);
    $this->get('/services/one')->assertOk();
});

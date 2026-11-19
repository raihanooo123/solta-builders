<?php

use App\Enums\PageSectionType;
use App\Enums\PageType;
use App\Http\Middleware\PlaceholderPage;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\Service;
use App\Models\User;
use App\Settings\CompanySettings;
use App\Settings\SiteSettings;
use App\Support\Launch\LaunchCheck;
use Database\Seeders\HomeContentSeeder;
use Illuminate\Routing\RouteCollection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\Str;

/**
 * A site with every launch requirement met. Placeholder routes are removed,
 * as they will be once the real pages exist.
 */
function launchReady(bool $ssrHealthy = true): void
{
    app()['env'] = 'production';
    config([
        'app.debug' => false,
        'app.url' => 'https://soltabuilders.co.uk',
        'solta.show_demo_data' => false,
        'solta.admin_email_domains' => ['soltabuilders.co.uk'],
        'inertia.ssr.enabled' => true,
    ]);
    Http::fake(['*/health' => Http::response('', $ssrHealthy ? 200 : 500)]);
    // As in production: no Vite dev server, whether or not one is running locally.
    Vite::useHotFile(storage_path('framework/testing-no-vite.hot'));

    $company = app(CompanySettings::class);
    $company->registered_office = '1 Example Street, Luton';
    $company->phone = '01632 960123';
    $company->email = 'hello@example.com';
    $company->save();

    $site = app(SiteSettings::class);
    $site->home_description = 'Builders in Luton.';
    $site->save();

    foreach (Page::REQUIRED_LEGAL_SLUGS as $slug) {
        Page::factory()->create(['type' => PageType::Legal, 'slug' => $slug, 'title' => Str::headline($slug), 'is_published' => true, 'body' => 'Final wording.']);
    }

    User::factory()->create(['email' => 'owner@soltabuilders.co.uk']);

    $routes = new RouteCollection;
    foreach (Route::getRoutes()->getRoutes() as $route) {
        if (! in_array(PlaceholderPage::class, $route->gatherMiddleware(), true)) {
            $routes->add($route);
        }
    }
    Route::setRoutes($routes);
}

/**
 * @return list<string>
 */
function blockers(): array
{
    return array_values(array_map(
        fn ($issue) => $issue->message,
        array_filter(app(LaunchCheck::class)->run(), fn ($issue) => $issue->blocking),
    ));
}

test('a site with everything in place is ready, exit code 0', function () {
    launchReady();

    $this->artisan('solta:launch-check')->expectsOutputToContain('Ready to launch')->assertSuccessful();
});

test('each launch blocker fails the check with a clear message', function (Closure $break, string $expected) {
    launchReady();
    $break();

    expect(implode("\n", blockers()))->toContain($expected);
    $this->artisan('solta:launch-check')->assertFailed();
})->with([
    'not production' => [fn () => app()['env'] = 'staging', 'APP_ENV is "staging"'],
    'demo data on' => [fn () => config(['solta.show_demo_data' => true]), 'SHOW_DEMO_DATA is on'],
    'debug on' => [fn () => config(['app.debug' => true]), 'APP_DEBUG is on'],
    'no registered office' => [function () {
        $company = app(CompanySettings::class);
        $company->registered_office = null;
        $company->save();
    }, 'Registered office address is missing'],
    'no phone' => [function () {
        $company = app(CompanySettings::class);
        $company->phone = null;
        $company->save();
    }, 'Phone number is missing'],
    'unreadable phone' => [function () {
        $company = app(CompanySettings::class);
        $company->phone = 'ring Dave';
        $company->save();
    }, 'cannot be read'],
    'no email' => [function () {
        $company = app(CompanySettings::class);
        $company->email = null;
        $company->save();
    }, 'Email address is missing'],
    'no meta description' => [function () {
        $site = app(SiteSettings::class);
        $site->home_description = null;
        $site->save();
    }, 'meta description is missing'],
    'unpublished legal page' => [fn () => Page::query()->where('slug', 'cookie-policy')->update(['is_published' => false]), '"Cookie Policy" is not published'],
    'empty legal page' => [fn () => Page::query()->where('slug', 'privacy-notice')->update(['body' => null]), 'published with no content'],
    'missing legal page' => [fn () => Page::query()->where('slug', 'complaints-procedure')->delete(), '"complaints-procedure" does not exist'],
    'placeholder route' => [fn () => Route::get('services', fn () => 'x')->middleware(PlaceholderPage::class)->name('services.index'), 'services.index (/services) is still a placeholder'],
    'admin domains not set' => [fn () => config(['solta.admin_email_domains' => []]), 'ADMIN_EMAIL_DOMAINS is not set'],
    'no admin user' => [fn () => User::query()->delete(), 'No user can sign in to the admin'],
    'SSR disabled' => [fn () => config(['inertia.ssr.enabled' => false]), 'Server-side rendering is disabled'],
]);

test('draft home content blocks launch, naming the fields still to replace', function () {
    $this->seed(HomeContentSeeder::class);
    launchReady();

    expect(implode("\n", blockers()))
        ->toContain('"Hero" section still has draft text in: eyebrow, heading, intro, teaser_heading')
        ->toContain('FAQ "Is the quote free?" is still draft text');
});

test('replacing all draft text clears the draft flag and the blocker', function () {
    $this->seed(HomeContentSeeder::class);
    launchReady();
    $cta = PageSection::query()->where('type', PageSectionType::CtaBand)->firstOrFail();
    expect($cta->is_draft)->toBeTrue();

    $cta->update(['heading' => 'Our own heading']);
    expect($cta->fresh()?->is_draft)->toBeTrue()
        ->and(implode("\n", blockers()))->toContain('"Call to action" section still has draft text in: intro');

    $cta->update(['intro' => 'Our own intro']);
    expect($cta->fresh()?->is_draft)->toBeFalse()
        ->and(implode("\n", blockers()))->not->toContain('"Call to action"');
});

test('draft text in a switched-off section does not block launch', function () {
    $this->seed(HomeContentSeeder::class);
    launchReady();
    PageSection::query()->where('type', '!=', PageSectionType::CtaBand)->update(['is_enabled' => false]);
    PageSection::query()->where('type', PageSectionType::CtaBand)->firstOrFail()->update(['heading' => 'Ours', 'intro' => 'Ours']);

    expect(blockers())->toBe([]);
});

test('an editor-written FAQ is not draft, and editing a draft FAQ clears it', function () {
    $this->seed(HomeContentSeeder::class);
    launchReady();
    $faqs = PageSection::query()->where('type', PageSectionType::Faqs)->firstOrFail();
    $faqs->faqs()->create(['question' => 'Our own question?', 'answer' => 'Our answer.', 'is_published' => true]);
    $faqs->faqs()->where('question', 'Is the quote free?')->firstOrFail()->update(['answer' => 'Our confirmed answer.']);

    expect(implode("\n", blockers()))
        ->not->toContain('Our own question?')
        ->not->toContain('Is the quote free?')
        ->toContain('Which areas do you cover?');
});

test('an unreachable SSR server is a warning, not a blocker', function () {
    launchReady(ssrHealthy: false);

    $this->artisan('solta:launch-check')->expectsOutputToContain('SSR server is not responding')->assertSuccessful();
});

test('json output lists blockers and warnings', function () {
    launchReady();
    config(['solta.show_demo_data' => true]);

    $exitCode = Artisan::call('solta:launch-check', ['--json' => true]);
    $report = json_decode(Artisan::output(), true, flags: JSON_THROW_ON_ERROR);

    expect($exitCode)->toBe(1)
        ->and($report['ready'])->toBeFalse()
        ->and(collect($report['blockers'])->pluck('message')->implode("\n"))->toContain('SHOW_DEMO_DATA is on')
        ->and($report['warnings'])->toBe([]);
});

test('a published service without its own intro or main text blocks launch', function () {
    launchReady();
    Service::factory()->create(['name' => 'Loft Conversions', 'intro' => null, 'body' => null]);
    Service::factory()->create(['name' => 'Kitchens', 'intro' => 'Intro', 'body' => null]);
    Service::factory()->create(['name' => 'Bathrooms', 'intro' => 'Intro', 'body' => 'Text']);
    Service::factory()->unpublished()->create(['name' => 'Draft service', 'intro' => null, 'body' => null]);

    expect(implode("\n", blockers()))
        ->toContain('"Loft Conversions" is published without intro or main text')
        ->toContain('"Kitchens" is published without main text')
        ->not->toContain('Bathrooms')
        ->not->toContain('Draft service');
});

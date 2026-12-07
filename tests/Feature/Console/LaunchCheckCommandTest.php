<?php

use App\Enums\AreaType;
use App\Enums\CoverageOutcome;
use App\Enums\CoverageRuleType;
use App\Enums\GuaranteeType;
use App\Enums\PageSectionType;
use App\Enums\PageType;
use App\Enums\ProjectType;
use App\Http\Middleware\PlaceholderPage;
use App\Models\Area;
use App\Models\Brand;
use App\Models\CoverageRule;
use App\Models\EstimatorRule;
use App\Models\Guarantee;
use App\Models\Guide;
use App\Models\InsurancePolicy;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\Project;
use App\Models\ProjectTimelineStep;
use App\Models\Service;
use App\Models\TeamMember;
use App\Models\User;
use App\Settings\CompanySettings;
use App\Settings\DraftSettings;
use App\Settings\SiteSettings;
use App\Support\Launch\LaunchCheck;
use App\Support\PublicCache;
use Database\Seeders\ContactContentSeeder;
use Database\Seeders\HomeContentSeeder;
use Database\Seeders\ProtectionContentSeeder;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\RouteCollection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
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
        $body = $slug === 'privacy-notice' ? 'Final wording, naming postcodes.io, Cloudflare Turnstile and callback requests.' : 'Final wording.';
        Page::factory()->create(['type' => PageType::Legal, 'slug' => $slug, 'title' => Str::headline($slug), 'is_published' => true, 'body' => $body]);
    }

    Page::factory()->create(['type' => PageType::Content, 'slug' => Page::ABOUT_SLUG, 'title' => 'About Us', 'is_published' => true, 'body' => 'Who we are.']);

    // The generated fallback share image (as built from the logo).
    Storage::fake('public');
    $brand = Brand::current();
    $brand->save();
    $brand->addMedia(UploadedFile::fake()->image('share-image.jpg', 1200, 630))->toMediaCollection(Brand::SHARE_IMAGE_GENERATED);

    // Public liability cover shown on the site.
    InsurancePolicy::factory()->create();

    User::factory()->owner()->withTwoFactor()->create(['email' => 'owner@soltabuilders.co.uk']);
    leadsReady();

    $routes = new RouteCollection;
    foreach (Route::getRoutes()->getRoutes() as $route) {
        if (! in_array(PlaceholderPage::class, $route->gatherMiddleware(), true)) {
            $routes->add($route);
        }
    }
    Route::setRoutes($routes);
}

/**
 * Final lead wording, a recipient, production Turnstile keys and real mail.
 */
function leadsReady(): void
{
    $site = app(SiteSettings::class);
    $site->lead_notification_emails = ['leads@soltabuilders.co.uk'];
    foreach ([...DraftSettings::SITE, ...DraftSettings::REVIEWS, ...DraftSettings::ENQUIRIES] as $property => $draft) {
        $site->{$property} = is_array($draft) ? ['Final wording for '.$property] : 'Final wording for '.$property;
    }
    $site->save();

    config([
        'services.turnstile.enabled' => true,
        'services.turnstile.site_key' => '0x4AAAAAAAreal',
        'services.turnstile.secret_key' => '0x4AAAAAAAsecret',
        'mail.default' => 'smtp',
        'mail.from.address' => 'hello@soltabuilders.co.uk',
    ]);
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

/**
 * @return string Markdown of about $words words, built from a seed so different seeds differ.
 */
function areaText(int $words, string $seed): string
{
    $vocabulary = ['terraces', 'semis', 'lofts', 'dormers', 'gardens', 'planning', 'brick', 'render', 'roof', 'kitchens', 'extensions', 'council', 'streets', 'chalk', 'clay', 'flint', 'victorian', 'edwardian', 'interwar', 'modern'];
    mt_srand(crc32($seed));

    return implode(' ', array_map(fn () => $vocabulary[mt_rand(0, count($vocabulary) - 1)], range(1, $words)));
}

test('area pages need an intro and at least 150 words of main text', function () {
    launchReady();
    Area::factory()->create(['name' => 'Harpenden', 'show_page' => true, 'intro' => null, 'body' => areaText(200, 'a')]);
    Area::factory()->create(['name' => 'Hitchin', 'show_page' => true, 'intro' => 'Intro', 'body' => areaText(120, 'b')]);
    Area::factory()->create(['name' => 'Hidden', 'show_page' => false, 'intro' => null, 'body' => null]);

    expect(implode("\n", blockers()))
        ->toContain('"Harpenden" has a page but no intro.')
        ->toContain('"Hitchin" has 120 words of main text; area pages need at least 150.')
        ->not->toContain('Hidden');
});

test('area pages that are near-copies of each other block launch, with the score', function () {
    launchReady();
    $template = 'Homeowners in :name often extend into the loft, because most houses in :name are 1930s semis with hipped roofs. '
        .'The council for :name usually accepts rear dormers under permitted development, but corner plots need care. '.areaText(140, 'shared');
    Area::factory()->create(['name' => 'St Albans', 'show_page' => true, 'intro' => 'Intro', 'body' => str_replace(':name', 'St Albans', $template)]);
    Area::factory()->create(['name' => 'Harpenden', 'show_page' => true, 'intro' => 'Intro', 'body' => str_replace(':name', 'Harpenden', $template)]);
    Area::factory()->create(['name' => 'Hitchin', 'show_page' => true, 'intro' => 'Intro', 'body' => areaText(180, 'unique-hitchin')]);

    $messages = implode("\n", blockers());

    expect($messages)->toContain('Main text of "Harpenden" and "St Albans" is 100% similar (limit 60%)')
        ->not->toMatch('/"Hitchin" and|and "Hitchin"/');
});

test('lead handling must be ready: recipients, final wording, Turnstile keys and real mail', function (Closure $break, string $expected) {
    launchReady();
    leadsReady();
    $break();

    expect(implode("\n", blockers()))->toContain($expected);
})->with([
    'no recipients' => [fn () => app(SiteSettings::class)->fill(['lead_notification_emails' => []])->save(), 'No lead notification addresses'],
    'bad recipient' => [fn () => app(SiteSettings::class)->fill(['lead_notification_emails' => ['nope']])->save(), '"nope" is not a valid email'],
    'draft message' => [fn () => app(SiteSettings::class)->fill(['coverage_message_covered' => DraftSettings::SITE['coverage_message_covered']])->save(), '"coverage_message_covered" is still the draft text'],
    'draft email body' => [fn () => app(SiteSettings::class)->fill(['confirmation_email_body' => DraftSettings::SITE['confirmation_email_body']])->save(), '"confirmation_email_body" is still the draft text'],
    'draft WhatsApp message' => [fn () => app(SiteSettings::class)->fill(['whatsapp_message_service' => DraftSettings::ENQUIRIES['whatsapp_message_service']])->save(), '"whatsapp_message_service" is still the draft text'],
    'draft callback times' => [fn () => app(SiteSettings::class)->fill(['callback_slots' => DraftSettings::ENQUIRIES['callback_slots']])->save(), '"callback_slots" is still the draft text'],
    'Turnstile off' => [fn () => config(['services.turnstile.enabled' => false]), 'Turnstile is switched off'],
    'Turnstile test keys' => [fn () => config(['services.turnstile.site_key' => '1x00000000000000000000AA']), 'test keys'],
    'Turnstile keys missing' => [fn () => config(['services.turnstile.secret_key' => '']), 'Turnstile keys are missing'],
    'log mailer' => [fn () => config(['mail.default' => 'log']), 'MAIL_MAILER is "log"'],
    'example.com sender' => [fn () => config(['mail.from.address' => 'hello@example.com']), 'MAIL_FROM_ADDRESS'],
]);

test('VAT registered without a VAT number blocks launch', function () {
    launchReady();
    app(CompanySettings::class)->fill(['vat_registered' => true, 'vat_number' => null])->save();

    expect(implode("\n", blockers()))->toContain('VAT registered is on but there is no VAT number');

    app(CompanySettings::class)->fill(['vat_number' => 'GB123456789'])->save();
    expect(implode("\n", blockers()))->not->toContain('VAT registered');
});

test('the estimator is only checked while it is switched on', function () {
    launchReady();
    EstimatorRule::factory()->create(['is_demo' => true]);

    expect(implode("\n", blockers()))->not->toContain('Estimator')->not->toContain('estimator_');
});

test('when on, the estimator needs real, recently reviewed rates and final wording; demo rules never count', function () {
    launchReady();
    $site = app(SiteSettings::class);
    $site->estimator_enabled = true;
    $site->save();
    config(['solta.show_demo_data' => true]); // even when demo data is visible
    EstimatorRule::factory()->create(['name' => 'Demo lofts', 'is_demo' => true]);

    expect(implode("\n", blockers()))
        ->toContain('Demo pricing "Demo lofts" is active')
        ->toContain('has no real (non-demo) active pricing rules')
        ->toContain('"estimator_finishes" is still the draft text')
        ->toContain('"estimator_disclaimer" is still the draft text')
        ->toContain('"estimate_email_subject" is still the draft text')
        ->toContain('"estimate_email_body" is still the draft text');
    expect(implode("\n", warnings()))->toContain('"Privacy Notice" does not mention: emailed estimates');

    EstimatorRule::factory()->create(['name' => 'Extensions', 'last_reviewed_on' => null]);
    EstimatorRule::factory()->create(['name' => 'Kitchens', 'last_reviewed_on' => now()->subMonths(7)]);
    EstimatorRule::factory()->create(['name' => 'Bathrooms', 'last_reviewed_on' => now()->subMonths(5)]);

    expect(implode("\n", blockers()))
        ->toContain('Rates for "Extensions" have never been reviewed')
        ->toContain('Rates for "Kitchens" were last reviewed on')
        ->not->toContain('Rates for "Bathrooms"')
        ->not->toContain('no real (non-demo)');
});

/**
 * @return list<string>
 */
function warnings(): array
{
    return array_values(array_map(
        fn ($issue) => $issue->message,
        array_filter(app(LaunchCheck::class)->run(), fn ($issue) => ! $issue->blocking),
    ));
}

test('analytics need a known provider with a valid site ID', function (?string $provider, ?string $siteId, ?string $blocker) {
    launchReady();
    app(SiteSettings::class)->fill(['analytics_provider' => $provider, 'analytics_site_id' => $siteId])->save();

    $analytics = array_values(array_filter(blockers(), fn (string $message): bool => str_contains($message, 'nalytics') || str_contains($message, 'Plausible') || str_contains($message, 'Fathom')));

    expect($analytics)->toBe($blocker === null ? [] : [$blocker]);
})->with([
    'none' => [null, null, null],
    'Plausible' => ['plausible', 'soltabuilders.co.uk', null],
    'Fathom' => ['fathom', 'ABCDEFGH', null],
    'no site ID' => ['plausible', null, 'Plausible is selected but the site domain (e.g. soltabuilders.co.uk) is missing.'],
    'wrong ID type' => ['fathom', 'soltabuilders.co.uk', 'Fathom is selected but the site ID (e.g. ABCDEFGH) is not valid ("soltabuilders.co.uk").'],
    'no provider' => [null, 'soltabuilders.co.uk', 'An analytics site ID is set but no provider: choose Plausible or Fathom, or clear the ID.'],
    'unknown provider' => ['matomo', '1', 'Unknown analytics provider "matomo": use Plausible or Fathom.'],
]);

test('a static robots.txt blocks launch', function () {
    launchReady();
    // A temporary public directory, so parallel tests never see this file.
    $public = sys_get_temp_dir().'/launch-check-public-'.uniqid();
    mkdir($public);
    file_put_contents($public.'/robots.txt', "User-agent: *\nDisallow:\n");
    app()->usePublicPath($public);

    expect(implode("\n", blockers()))->toContain('public/robots.txt exists');

    unlink($public.'/robots.txt');
    rmdir($public);
});

test('a redirect chain or self-redirect written outside the app blocks launch', function () {
    launchReady();
    DB::table('redirects')->insert([
        ['from_path' => '/a', 'to_path' => '/b', 'status_code' => 301, 'is_active' => true, 'hits' => 0],
        ['from_path' => '/b', 'to_path' => '/c', 'status_code' => 301, 'is_active' => true, 'hits' => 0],
        ['from_path' => '/self', 'to_path' => '/self/', 'status_code' => 301, 'is_active' => true, 'hits' => 0],
    ]);

    expect(implode("\n", blockers()))
        ->toContain('/a → /b is a chain (/b is redirected too)')
        ->toContain('/self redirects to itself.')
        ->not->toContain('/b → /c');
});

test('legal pages that do not name the services in use get a warning', function () {
    launchReady();
    app(SiteSettings::class)->fill(['analytics_provider' => 'plausible', 'analytics_site_id' => 'soltabuilders.co.uk', 'attribution_consent_enabled' => true])->save();
    Page::query()->where('slug', 'privacy-notice')->update(['body' => 'We use postcodes.io and call back when asked (callback requests).']);

    expect(implode("\n", warnings()))
        ->toContain('"Privacy Notice" does not mention: Cloudflare Turnstile (spam check on the quote form); Plausible (website analytics).')
        ->toContain('"Cookie Policy" does not mention: Plausible (cookieless analytics); solta_consent (stores the cookie choice); solta_attribution (campaign tracking, with consent).');

    Page::query()->where('slug', 'privacy-notice')->update(['body' => 'postcodes.io, Cloudflare Turnstile, callback requests and Plausible.']);
    Page::query()->where('slug', 'cookie-policy')->update(['body' => 'Plausible sets no cookies. solta_consent records your choice; solta_attribution remembers the campaign.']);

    expect(implode("\n", warnings()))->not->toContain('does not mention');
});

test('no share image at all is a warning', function () {
    launchReady();
    Brand::current()->clearMediaCollection(Brand::SHARE_IMAGE_GENERATED);
    PublicCache::flush();

    expect(implode("\n", warnings()))->toContain('No social sharing image')
        ->and(blockers())->toBe([]);
});

test('the About page must be published with content, since the menus link to it', function (array $state, ?string $blocker) {
    launchReady();
    Page::query()->where('slug', Page::ABOUT_SLUG)->update($state);

    $about = array_values(array_filter(blockers(), fn (string $message): bool => str_contains($message, 'About page')));

    expect($about)->toBe($blocker === null ? [] : [$blocker]);
})->with([
    'published with text' => [[], null],
    'unpublished' => [['is_published' => false], 'The About page is not published (the header and footer menus link to it).'],
    'empty' => [['body' => null], 'The About page is published with no content.'],
]);

test('every admin must have two-factor sign-in, and there must be an owner', function () {
    launchReady();
    User::factory()->editor()->create(['email' => 'editor@soltabuilders.co.uk']);

    expect(implode("\n", blockers()))->toContain('editor@soltabuilders.co.uk has not set up two-factor sign-in (required for every admin).');

    User::query()->update(['role' => 'editor', 'app_authentication_secret' => null]);
    expect(implode("\n", blockers()))->toContain('No admin has the owner role');
});

test('protection: a third-party guarantee with no provider blocks; missing public liability cover or certificate is a warning', function () {
    launchReady();
    InsurancePolicy::query()->delete();

    expect(implode("\n", warnings()))
        ->toContain('No current public liability policy is shown on the site')
        ->toContain('the “Your protection” page and its links are hidden');

    InsurancePolicy::factory()->create(['certificate_public' => true]);
    Guarantee::factory()->create(['name' => 'Backed scheme', 'type' => GuaranteeType::InsuranceBacked, 'provider' => null]);

    expect(implode("\n", warnings()))
        ->not->toContain('No current public liability policy')
        ->toContain('Public liability policy: visitors may view the certificate, but none is uploaded.')
        ->and(implode("\n", blockers()))->toContain('Guarantee "Backed scheme" is a third-party scheme with no provider named');
});

test('draft protection and team text blocks launch', function () {
    $this->seed(ProtectionContentSeeder::class);
    launchReady();

    expect(implode("\n", blockers()))
        ->toContain('Protection page, "Our commitments" section still has draft text in: eyebrow, heading, items')
        ->toContain('Content-template page, "Meet the team" section still has draft text in: eyebrow, heading');
});

test('a published team member without a photo is a warning', function () {
    launchReady();
    TeamMember::factory()->create(['name' => 'Sam Example']);
    TeamMember::factory()->unpublished()->create(['name' => 'Hidden Person']);

    expect(implode("\n", warnings()))
        ->toContain('Team member "Sam Example" has no photo')
        ->not->toContain('Hidden Person');
});

test('a completed project without the client’s brief or a timeline is a warning', function () {
    launchReady();
    Project::factory()->create(['type' => ProjectType::Completed, 'title' => 'Bare project', 'brief' => null]);
    $full = Project::factory()->create(['type' => ProjectType::Completed, 'title' => 'Full case study', 'brief' => 'More space.']);
    ProjectTimelineStep::factory()->for($full)->create();
    Project::factory()->example()->create(['title' => 'Example', 'brief' => null]);

    expect(implode("\n", warnings()))
        ->toContain('Project "Bare project" is missing the client’s brief and a build timeline.')
        ->not->toContain('Full case study')
        ->not->toContain('"Example"');
});

test('with no callback times the callback form is hidden, which is a warning', function () {
    launchReady();
    expect(implode("\n", warnings()))->not->toContain('No callback times');

    app(SiteSettings::class)->fill(['callback_slots' => []])->save();

    expect(implode("\n", warnings()))->toContain('No callback times are set')
        ->and(implode("\n", blockers()))->not->toContain('callback');
});

test('draft callback and "What happens next?" text blocks launch', function () {
    $this->seed(ContactContentSeeder::class);
    launchReady();

    expect(implode("\n", blockers()))
        ->toContain('Contact page, "Callback request form" section still has draft text in: heading, intro')
        ->toContain('Quote page, "How we work" section still has draft text in: heading, items');
});

test('guides: published demo or empty guides block launch; a guide not reviewed for a year is a warning', function () {
    launchReady();
    Guide::factory()->create(['title' => 'Sample guide', 'is_demo' => true]);
    Guide::factory()->create(['title' => 'Empty guide', 'body' => null]);
    Guide::factory()->create(['title' => 'Old guide', 'last_reviewed_on' => now()->subMonths(Guide::REVIEW_MONTHS + 1)]);
    Guide::factory()->create(['title' => 'Fresh guide']);
    Guide::factory()->unpublished()->create(['title' => 'Unfinished guide', 'body' => null]);

    expect(implode("\n", blockers()))
        ->toContain('Guide "Sample guide" is demo content and is published')
        ->toContain('Guide "Empty guide" is published with no text.')
        ->not->toContain('Unfinished guide')
        ->and(implode("\n", warnings()))
        ->toContain('Guide "Old guide" has not been reviewed for over 12 months')
        ->not->toContain('Fresh guide');
});

test('the draft planning disclaimer blocks launch only while a planning guide is published', function () {
    launchReady();
    Guide::factory()->create();

    expect(implode("\n", blockers()))->not->toContain('guides_planning_disclaimer');

    Guide::factory()->planning()->create();

    expect(implode("\n", blockers()))->toContain('Site setting "guides_planning_disclaimer" is still the draft text');

    app(SiteSettings::class)->fill(['guides_planning_disclaimer' => 'Final wording.'])->save();

    expect(implode("\n", blockers()))->not->toContain('guides_planning_disclaimer');
});

test('coverage rules and area pages missing from the coverage map are warnings', function () {
    launchReady();
    fakeServices(['postcodes' => fn (Request $request) => str_ends_with($request->url(), '/LU1')
        ? Http::response(['result' => ['latitude' => 51.879, 'longitude' => -0.417]])
        : Http::response([], 404)]);
    CoverageRule::factory()->create(['type' => CoverageRuleType::PostcodeDistrict, 'value' => 'ZZ9', 'outcome' => CoverageOutcome::Covered]);
    CoverageRule::factory()->create(['type' => CoverageRuleType::PostcodeDistrict, 'value' => 'ZZ8', 'outcome' => CoverageOutcome::NotCovered]);
    CoverageRule::factory()->create(['type' => CoverageRuleType::PostcodeDistrict, 'value' => 'LU1', 'outcome' => CoverageOutcome::Covered]);
    Area::factory()->create(['type' => AreaType::Town, 'name' => 'Unplaced Town', 'show_page' => true]);
    Area::factory()->create(['type' => AreaType::Town, 'name' => 'Placed Town', 'show_page' => true, 'map_postcode' => 'LU1']);

    expect(implode("\n", warnings()))
        ->toContain('These coverage rules have no map position (open and save them again to look it up): ZZ9.')
        ->toContain('These area pages are not on the map (set a map postcode): Unplaced Town.')
        ->not->toContain('Placed Town')
        ->and(implode("\n", blockers()))->not->toContain('map');
});

test('an uploaded video without captions is a warning, and YouTube or Vimeo must be in the privacy notice once used', function () {
    launchReady();
    $project = Project::factory()->create(['title' => 'Loft with video', 'video_title' => 'Tour']);
    $project->addMedia(UploadedFile::fake()->createWithContent('tour.mp4', "\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00mp42isom".str_repeat("\x00", 64)))->toMediaCollection(Project::VIDEO);
    Service::factory()->create(['video_url' => 'https://youtu.be/dQw4w9WgXcQ', 'video_title' => 'Tour']);
    Project::factory()->create(['is_published' => false, 'video_url' => 'https://vimeo.com/76979871']);

    expect(implode("\n", warnings()))
        ->toContain('Project "Loft with video" has an uploaded video without captions (.vtt).')
        ->toContain('"Privacy Notice" does not mention: YouTube (videos that play from YouTube when pressed)')
        ->not->toContain('Vimeo')
        ->and(implode("\n", blockers()))->not->toContain('video');
});

<?php

use App\Enums\PageType;
use App\Models\Lead;
use App\Models\Page;
use App\Settings\SiteSettings;
use App\Support\Consent\Consent;
use App\Support\PublicCache;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    Mail::fake();
    Storage::fake('local');
    fakeServices();
    app(SiteSettings::class)->fill(['lead_notification_emails' => ['leads@example.org']])->save();
});

function offerAttribution(): void
{
    app(SiteSettings::class)->fill(['attribution_consent_enabled' => true])->save();
    PublicCache::flush();
}

function attributionCookie(array $values = []): string
{
    return json_encode([
        'utm_source' => 'facebook',
        'utm_campaign' => 'spring-lofts',
        'landing_page' => '/services/loft-conversions?utm_source=facebook&utm_campaign=spring-lofts',
        'referrer' => 'https://l.facebook.com/',
        ...$values,
    ], JSON_THROW_ON_ERROR);
}

test('by default no optional category is offered, so no banner shows', function () {
    expect(app(SiteSettings::class)->attribution_consent_enabled)->toBeFalse();

    $this->get('/')->assertInertia(fn (AssertableInertia $page) => $page
        ->where('consent.categories', [])
        ->where('consent.cookie', 'solta_consent')
        ->where('consent.maxAgeDays', 180));
});

test('cookieless analytics alone do not bring up the banner', function () {
    app(SiteSettings::class)->fill(['analytics_provider' => 'plausible', 'analytics_site_id' => 'soltabuilders.co.uk'])->save();

    $this->get('/')->assertInertia(fn (AssertableInertia $page) => $page->where('consent.categories', []));
});

test('switching on campaign tracking offers it as a consent category, with the cookie policy link', function () {
    Page::factory()->create(['type' => PageType::Legal, 'slug' => 'cookie-policy']);
    offerAttribution();

    $this->get('/')->assertInertia(fn (AssertableInertia $page) => $page
        ->where('consent.categories', [[
            'key' => 'attribution',
            'label' => 'Campaign tracking',
            'description' => __('site.consent.categories.attribution.description'),
        ]])
        ->where('consent.policyHref', '/cookie-policy'));
});

test('consent is read only from a valid cookie for the current version', function (?string $cookie, bool $granted) {
    offerAttribution();
    $request = Request::create('/');

    if ($cookie !== null) {
        $request->cookies->set('solta_consent', $cookie);
    }

    expect(app(Consent::class)->granted($request, 'attribution'))->toBe($granted);
})->with([
    'accepted' => ['v1.attribution:1', true],
    'rejected' => ['v1.attribution:0', false],
    'no cookie' => [null, false],
    'older version' => ['v0.attribution:1', false],
    'malformed' => ['attribution=1', false],
    'other category only' => ['v1.marketing:1', false],
]);

test('consent counts for nothing while the category is not offered', function () {
    $request = Request::create('/');
    $request->cookies->set('solta_consent', 'v1.attribution:1');

    expect(app(Consent::class)->granted($request, 'attribution'))->toBeFalse();
});

test('attribution is kept across pages only with consent', function () {
    offerAttribution();

    $this->withUnencryptedCookie('solta_attribution', attributionCookie())
        ->get('/quote')
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('initial.utm', [])
            ->where('initial.landing_page', null));

    $this->withUnencryptedCookie('solta_consent', 'v1.attribution:1')
        ->withUnencryptedCookie('solta_attribution', attributionCookie())
        ->get('/quote')
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('initial.utm', ['utm_source' => 'facebook', 'utm_campaign' => 'spring-lofts'])
            ->where('initial.landing_page', '/services/loft-conversions?utm_source=facebook&utm_campaign=spring-lofts')
            ->where('initial.referrer', 'https://l.facebook.com/'));
});

test('UTM parameters on the quote URL win over the remembered ones', function () {
    offerAttribution();

    $this->withUnencryptedCookie('solta_consent', 'v1.attribution:1')
        ->withUnencryptedCookie('solta_attribution', attributionCookie())
        ->get('/quote?utm_source=google')
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('initial.utm', ['utm_source' => 'google'])
            ->where('initial.landing_page', null));
});

test('a remembered record with odd values is cleaned up', function () {
    offerAttribution();

    $this->withUnencryptedCookie('solta_consent', 'v1.attribution:1')
        ->withUnencryptedCookie('solta_attribution', attributionCookie(['landing_page' => 'javascript:alert(1)', 'referrer' => 'data:text/html,x', 'utm_term' => ['array']]))
        ->get('/quote')
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('initial.landing_page', null)
            ->where('initial.referrer', null)
            ->where('initial.utm', ['utm_source' => 'facebook', 'utm_campaign' => 'spring-lofts']));
});

test('the landing page and referrer are saved with the lead only with consent at submission', function () {
    offerAttribution();
    $fields = ['landing_page' => '/services/loft-conversions', 'referrer' => 'https://l.facebook.com/', 'utm_source' => 'facebook'];

    $this->post('/quote', validQuote($fields))->assertRedirect('/quote/thanks');
    $this->withUnencryptedCookie('solta_consent', 'v1.attribution:1')->post('/quote', validQuote($fields))->assertRedirect('/quote/thanks');

    [$without, $with] = Lead::query()->orderBy('id')->get()->all();

    expect($without->landing_page)->toBeNull()->and($without->referrer)->toBeNull()
        ->and($with->landing_page)->toBe('/services/loft-conversions')
        ->and($with->referrer)->toBe('https://l.facebook.com/')
        ->and($with->utm_source)->toBe('facebook');
});

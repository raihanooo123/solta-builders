<?php

use App\Enums\PageSectionType;
use App\Models\PageSection;
use App\Settings\CompanySettings;
use Database\Seeders\AreaSeeder;
use Database\Seeders\ContactContentSeeder;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    config(['app.url' => 'https://soltabuilders.co.uk']);
    $company = app(CompanySettings::class);
    $company->fill([
        'phone' => '01582 000000',
        'whatsapp' => '07700 900123',
        'email' => 'hello@soltabuilders.co.uk',
        'base_town' => 'Luton',
        'registered_office' => '1 Registered Street, Somewhere Else',
    ])->save();
});

test('the contact page shows the ways to get in touch, the location, the quote form and the checker', function () {
    $this->seed([AreaSeeder::class, ContactContentSeeder::class]);

    $this->get('/contact')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('contact')
            ->where('sections.0.type', 'hero')
            ->where('sections.0.heading', 'Contact us')
            ->where('sections.0.breadcrumbs.1', ['label' => 'Contact us', 'href' => null])
            ->where('sections.1.type', 'contact_details')
            ->where('sections.1.heading', 'Get in touch')
            ->where('sections.1.basedIn', 'Based in Luton')
            ->where('sections.1.serviceArea', 'London & the Home Counties')
            ->where('sections.1.phone.href', 'tel:+441582000000')
            ->where('sections.1.whatsapp.href', fn (string $href) => str_starts_with($href, 'https://wa.me/447700900123'))
            ->where('sections.1.email.href', 'mailto:hello@soltabuilders.co.uk')
            ->where('sections.1.quote.href', '/quote')
            ->where('sections.1.checkerAction', '/quote')
            ->where('sections.2.type', 'callback')
            ->where('sections.3.type', 'areas')
            ->where('seo.canonical', 'https://soltabuilders.co.uk/contact')
            ->where('seo.title', 'Contact us | Solta Builders'));
});

test('the registered office is not presented as the place to visit', function () {
    $this->seed(ContactContentSeeder::class);

    $this->get('/contact')->assertInertia(fn (AssertableInertia $page) => $page
        ->where('sections', fn ($sections) => ! str_contains(json_encode($sections, JSON_THROW_ON_ERROR), 'Registered Street')));

    // It stays in the footer as the legal disclosure (shared company details).
    $this->get('/contact')->assertInertia(fn (AssertableInertia $page) => $page->where('company.registeredOffice', '1 Registered Street, Somewhere Else'));
});

test('contact methods that are not set are left out', function () {
    $this->seed(ContactContentSeeder::class);
    app(CompanySettings::class)->fill(['whatsapp' => null, 'email' => null])->save();

    $this->get('/contact')->assertInertia(fn (AssertableInertia $page) => $page
        ->where('sections.1.whatsapp', null)
        ->where('sections.1.email', null)
        ->where('sections.1.phone.label', '01582 000000'));
});

test('without seeded sections the page still has its H1 and contact details are optional', function () {
    $this->get('/contact')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
        ->where('sections.0.type', 'hero')
        ->where('sections.0.heading', 'Contact us')
        ->has('sections', 1));
});

test('the structured data marks it as the contact page of the business', function () {
    $this->seed(ContactContentSeeder::class);

    $html = (string) $this->get('/contact')->getContent();
    preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $html, $match);
    $graph = collect(json_decode($match[1] ?? '{}', true)['@graph'] ?? []);

    expect($graph->firstWhere('@type', 'ContactPage'))->toMatchArray([
        'url' => 'https://soltabuilders.co.uk/contact',
        'about' => ['@id' => 'https://soltabuilders.co.uk/#organisation'],
    ])->and($graph->firstWhere('@type', 'GeneralContractor')['telephone'] ?? null)->toBe('+441582000000')
        ->and($graph->firstWhere('@type', 'BreadcrumbList'))->not->toBeNull()
        ->and(json_encode($graph->firstWhere('@type', 'GeneralContractor')))->not->toContain('Registered Street');
});

test('the quote form is the only form: there is no separate contact form endpoint', function () {
    expect(collect(Route::getRoutes()->getRoutes())
        ->filter(fn ($route) => $route->uri() === 'contact')
        ->flatMap(fn ($route) => $route->methods())
        ->all())->toBe(['GET', 'HEAD']);
});

test('the contact page sections are draft text until edited, and block launch', function () {
    $this->seed(ContactContentSeeder::class);

    expect(PageSection::query()->where('page', 'contact')->pluck('is_draft')->unique()->all())->toBe([true]);

    PageSection::query()->where('page', 'contact')->where('type', PageSectionType::ContactDetails)->firstOrFail()
        ->update(['heading' => 'Talk to us', 'intro' => 'Our own words.']);

    expect(PageSection::query()->where('page', 'contact')->where('type', PageSectionType::ContactDetails)->value('is_draft'))->toBeFalse();
});

test('the contact page is in the sitemap', function () {
    $this->seed(ContactContentSeeder::class);

    expect(sitemapLocations((string) $this->get('/sitemap.xml')->getContent()))->toContain('https://soltabuilders.co.uk/contact');
});

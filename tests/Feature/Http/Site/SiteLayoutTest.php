<?php

use App\Models\NavigationItem;
use App\Settings\CompanySettings;
use Inertia\Testing\AssertableInertia;

test('every page shares company details, menus and interface wording', function () {
    NavigationItem::factory()->create(['label' => 'Contact', 'route_name' => 'contact']);

    $this->get('/')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('company.legalName', 'Solta Builders Limited')
            ->where('company.companyNumber', '17549131')
            ->where('company.placeOfRegistration', 'England and Wales')
            ->where('company.quote.href', '/quote')
            ->where('navigation.header.0.label', 'Contact')
            ->where('translations', fn ($translations) => $translations['site.skip_to_content'] === 'Skip to main content'
                && str_contains($translations['site.footer.registration'], ':number'))
        );
});

test('shared company details refresh when settings are saved', function () {
    $this->get('/')->assertInertia(fn (AssertableInertia $page) => $page->where('company.phone', null));

    $settings = app(CompanySettings::class);
    $settings->phone = '01632 960123';
    $settings->save();

    $this->get('/')->assertInertia(fn (AssertableInertia $page) => $page->where('company.phone.href', 'tel:+441632960123'));
});

test('the site uses British English', function () {
    expect(app()->getLocale())->toBe('en_GB');
});

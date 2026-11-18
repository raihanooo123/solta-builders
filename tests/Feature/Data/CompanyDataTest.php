<?php

use App\Data\CompanyData;
use App\Settings\CompanySettings;
use App\Settings\SiteSettings;

function companyData(array $company = [], array $site = []): CompanyData
{
    $companySettings = app(CompanySettings::class)->fill($company);
    $siteSettings = app(SiteSettings::class)->fill($site);

    return CompanyData::fromSettings($companySettings, $siteSettings);
}

test('contact methods that are not set are left out', function () {
    $data = companyData(['phone' => null, 'whatsapp' => '', 'email' => null]);

    expect($data->phone)->toBeNull()
        ->and($data->whatsapp)->toBeNull()
        ->and($data->email)->toBeNull();
});

test('contact methods keep their display form and get link targets', function () {
    $data = companyData([
        'phone' => '01632 960123',
        'whatsapp' => '07700 900123',
        'email' => 'hello@example.com',
    ]);

    expect($data->phone?->label)->toBe('01632 960123')
        ->and($data->phone?->href)->toBe('tel:+441632960123')
        ->and($data->whatsapp?->href)->toBe('https://wa.me/447700900123')
        ->and($data->email?->href)->toBe('mailto:hello@example.com');
});

test('unusable contact details are left out rather than linked', function () {
    $data = companyData(['phone' => 'ask for Dave', 'email' => 'not-an-email']);

    expect($data->phone)->toBeNull()->and($data->email)->toBeNull();
});

test('only complete opening hours and https social links are kept', function () {
    $data = companyData([
        'opening_hours' => [
            ['days' => 'Monday to Friday', 'hours' => '8am to 6pm'],
            ['days' => 'Sunday', 'hours' => ''],
        ],
        'socials' => [
            'facebook' => 'https://facebook.com/example',
            'instagram' => 'javascript:alert(1)',
            'linkedin' => '',
        ],
    ]);

    expect($data->openingHours)->toHaveCount(1)
        ->and($data->openingHours[0]->days)->toBe('Monday to Friday')
        ->and($data->socials)->toHaveCount(1)
        ->and($data->socials[0]->network)->toBe('facebook');
});

test('the quote call to action uses the label from site settings', function () {
    $data = companyData(site: ['cta_label' => 'Book a survey']);

    expect($data->quote->label)->toBe('Book a survey')
        ->and($data->quote->href)->toBe('/quote');
});

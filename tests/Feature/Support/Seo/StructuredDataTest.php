<?php

use App\Data\Home\FaqData;
use App\Data\Home\FaqsSectionData;
use App\Enums\AreaType;
use App\Enums\PageSectionType;
use App\Models\Area;
use App\Settings\CompanySettings;
use App\Support\Seo\StructuredData;

function contractor(array $company = []): array
{
    app(CompanySettings::class)->fill($company);

    return app(StructuredData::class)->generalContractor();
}

/**
 * @param  array<array-key, mixed>  $data
 */
function containsEmptyValues(array $data): bool
{
    foreach ($data as $value) {
        if ($value === null || $value === '' || $value === [] || (is_array($value) && containsEmptyValues($value))) {
            return true;
        }
    }

    return false;
}

test('fields without values are left out entirely', function () {
    $schema = contractor(['phone' => null, 'email' => null, 'vat_number' => null, 'base_postcode' => null, 'opening_hours' => [], 'socials' => []]);

    expect($schema)->not->toHaveKeys(['telephone', 'email', 'vatID', 'openingHoursSpecification', 'sameAs', 'logo', 'areaServed'])
        ->and($schema['address'])->not->toHaveKey('postalCode')
        ->and(containsEmptyValues($schema))->toBeFalse();
});

test('real values become schema.org fields', function () {
    $schema = contractor([
        'phone' => '01632 960123',
        'email' => 'hello@example.com',
        'vat_number' => 'GB123456789',
        'base_postcode' => 'LU1 1AA',
        'socials' => ['facebook' => 'https://facebook.com/example', 'bad' => 'http://insecure.example'],
        'opening_hours' => [['day' => 'monday', 'closed' => false, 'periods' => [['opens' => '08:00', 'closes' => '18:00']]]],
    ]);

    expect($schema['@type'])->toBe('GeneralContractor')
        ->and($schema['legalName'])->toBe('Solta Builders Limited')
        ->and($schema['telephone'])->toBe('+441632960123')
        ->and($schema['email'])->toBe('hello@example.com')
        ->and($schema['vatID'])->toBe('GB123456789')
        ->and($schema['identifier']['value'])->toBe('17549131')
        ->and($schema['address'])->toBe(['@type' => 'PostalAddress', 'addressLocality' => 'Luton', 'postalCode' => 'LU1 1AA', 'addressCountry' => 'GB'])
        ->and($schema['sameAs'])->toBe(['https://facebook.com/example'])
        ->and($schema['openingHoursSpecification'][0]['dayOfWeek'])->toBe(['https://schema.org/Monday']);
});

test('areas served are regions without counties, then counties', function () {
    $london = Area::factory()->create(['type' => AreaType::Region, 'name' => 'London']);
    $homeCounties = Area::factory()->create(['type' => AreaType::Region, 'name' => 'Home Counties', 'sort_order' => 1]);
    Area::factory()->create(['type' => AreaType::County, 'name' => 'Hertfordshire', 'parent_id' => $homeCounties->id]);
    Area::factory()->create(['type' => AreaType::Town, 'name' => 'Luton', 'parent_id' => $london->id]);

    expect(contractor()['areaServed'])->toBe([
        ['@type' => 'City', 'name' => 'London'],
        ['@type' => 'AdministrativeArea', 'name' => 'Hertfordshire'],
    ]);
});

test('there is never an aggregate rating', function () {
    expect(contractor())->not->toHaveKey('aggregateRating');
});

test('the home graph adds an FAQPage when the FAQ section is shown', function () {
    $faqs = new FaqsSectionData(PageSectionType::Faqs, null, 'Questions', null, [new FaqData('Is the quote free?', 'Yes.')]);

    $graph = app(StructuredData::class)->forHome([$faqs])['@graph'];

    expect($graph[1])->toBe([
        '@type' => 'FAQPage',
        'mainEntity' => [['@type' => 'Question', 'name' => 'Is the quote free?', 'acceptedAnswer' => ['@type' => 'Answer', 'text' => 'Yes.']]],
    ]);
});

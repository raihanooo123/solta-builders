<?php

use App\Settings\CompanySettings;

test('company settings load with their seeded defaults', function () {
    $settings = app(CompanySettings::class);

    expect($settings->legal_name)->toBe('Solta Builders Limited')
        ->and($settings->company_number)->toBe('17549131')
        ->and($settings->opening_hours)->toBe([])
        ->and($settings->socials)->toBe([]);
});

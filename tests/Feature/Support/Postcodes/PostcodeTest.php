<?php

use App\Support\Postcodes\Postcode;

test('valid UK postcodes are formatted and split into area and district', function (string $input, string $formatted, string $area, string $district) {
    $postcode = Postcode::parse($input);

    expect($postcode?->formatted)->toBe($formatted)
        ->and($postcode?->area)->toBe($area)
        ->and($postcode?->district)->toBe($district);
})->with([
    ['lu1 1aa', 'LU1 1AA', 'LU', 'LU1'],
    ['SW1A1AA', 'SW1A 1AA', 'SW', 'SW1A'],
    ['  ec1a 1bb ', 'EC1A 1BB', 'EC', 'EC1A'],
    ['M1 1AE', 'M1 1AE', 'M', 'M1'],
    ['W1A 0AX', 'W1A 0AX', 'W', 'W1A'],
    ['DN55 1PT', 'DN55 1PT', 'DN', 'DN55'],
]);

test('invalid postcodes are rejected', function (?string $input) {
    expect(Postcode::parse($input))->toBeNull()->and(Postcode::isValid($input))->toBeFalse();
})->with(['', null, 'LU1', 'not a postcode', '12345', 'LU1 1A', 'QQ1 1AA', 'LU1 1CI']);

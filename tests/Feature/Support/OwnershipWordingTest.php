<?php

use App\Support\OwnershipWording;

test('wording that presents work as ours is detected', function (string $text) {
    expect(OwnershipWording::claimsOwnership($text))->toBeTrue();
})->with([
    'Our loft conversion in Luton',
    'A kitchen we fitted last year',
    'Dormer built by us',
    'One of ours',
    'We’ve extended this house',
    'Rear extension by Solta Builders',
    'A Solta project',
    'Work by Solta Builders Limited',
]);

test('neutral descriptions are fine', function (string $text) {
    expect(OwnershipWording::claimsOwnership($text))->toBeFalse();
})->with([
    'Dormer loft conversion on a semi-detached house',
    'Open-plan kitchen with roof lights',
    'Example of a single-storey rear extension',
    'Bathroom with walk-in shower',
    'Flour on a worktop',
    '',
]);

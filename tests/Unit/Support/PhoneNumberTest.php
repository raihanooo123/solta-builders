<?php

use App\Support\PhoneNumber;

test('UK numbers become E.164', function (string $input, string $expected) {
    expect(PhoneNumber::toE164($input))->toBe($expected);
})->with([
    'national with spaces' => ['01632 960123', '+441632960123'],
    'international' => ['+44 1632 960123', '+441632960123'],
    'international with 00' => ['0044 1632 960123', '+441632960123'],
    'mobile with punctuation' => ['07700-900 123', '+447700900123'],
]);

test('unreadable numbers give no link', function (string $input) {
    expect(PhoneNumber::toE164($input))->toBeNull()
        ->and(PhoneNumber::telHref($input))->toBeNull()
        ->and(PhoneNumber::whatsAppHref($input))->toBeNull();
})->with(['', 'call us', '1632 960123', '+44 12']);

test('link targets for phone and WhatsApp', function () {
    expect(PhoneNumber::telHref('01632 960123'))->toBe('tel:+441632960123')
        ->and(PhoneNumber::whatsAppHref('07700 900123'))->toBe('https://wa.me/447700900123');
});

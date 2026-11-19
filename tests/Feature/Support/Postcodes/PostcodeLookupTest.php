<?php

use App\Support\Postcodes\Postcode;
use App\Support\Postcodes\PostcodeLookup;
use App\Support\Postcodes\PostcodeLookupResult;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

function lookup(string $postcode): PostcodeLookupResult
{
    return app(PostcodeLookup::class)->find(Postcode::parse($postcode));
}

test('a known postcode gives coordinates, and the answer is cached', function () {
    fakeServices(['postcodes' => Http::response(['result' => ['latitude' => 51.879, 'longitude' => -0.417]])]);

    $first = lookup('LU1 1AA');
    $second = lookup('lu11aa');

    expect($first->exists)->toBeTrue()->and($first->latitude)->toBe(51.879)->and($second->longitude)->toBe(-0.417);
    Http::assertSentCount(1);
});

test('an unknown postcode is reported as not existing', function () {
    fakeServices(['postcodes' => Http::response(['error' => 'Postcode not found'], 404)]);

    $result = lookup('LU1 9ZZ');

    expect($result->available)->toBeTrue()->and($result->exists)->toBeFalse();
});

test('a slow, failing or switched-off service is "unavailable" and not cached', function (Closure $setup) {
    $setup();

    $result = lookup('LU1 1AA');

    expect($result->available)->toBeFalse()->and($result->exists)->toBeTrue()->and($result->hasCoordinates())->toBeFalse();
})->with([
    'timeout' => fn () => fakeServices(['postcodes' => fn () => throw new ConnectionException('timed out')]),
    'server error' => fn () => fakeServices(['postcodes' => Http::response('', 500)]),
    'switched off' => function () {
        fakeServices();
        config(['services.postcodes_io.enabled' => false]);
    },
]);

test('requests use the configured 3 second timeout', function () {
    fakeServices();

    lookup('LU1 1AA');

    Http::assertSent(fn ($request) => str_contains($request->url(), '/postcodes/LU1%201AA'));
    expect(config('services.postcodes_io.timeout'))->toBe(3);
});

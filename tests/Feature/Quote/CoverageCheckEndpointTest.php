<?php

use App\Enums\CoverageOutcome;
use App\Models\CoverageRule;
use App\Settings\SiteSettings;
use Illuminate\Support\Facades\Http;

beforeEach(fn () => fakeServices());

test('the checker returns the outcome, the message from settings, a link to the quote form and where the postcode is', function () {
    CoverageRule::factory()->create(['value' => 'LU', 'outcome' => CoverageOutcome::Covered]);
    app(SiteSettings::class)->fill(['coverage_message_covered' => 'Yes, we cover you.'])->save();

    $this->postJson('/coverage-check', ['postcode' => 'lu11aa'])
        ->assertOk()
        ->assertExactJson([
            'postcode' => 'LU1 1AA',
            'outcome' => 'covered',
            'message' => 'Yes, we cover you.',
            'quoteHref' => '/quote?postcode=LU1%201AA',
            'latitude' => 51.8787,
            'longitude' => -0.42,
        ]);
});

test('postcodes outside every rule get the "by request" message', function () {
    $this->postJson('/coverage-check', ['postcode' => 'EH1 1AA'])
        ->assertOk()
        ->assertJsonPath('outcome', 'on_request')
        ->assertJsonPath('message', app(SiteSettings::class)->coverage_message_on_request);
});

test('badly formatted and unknown postcodes are validation errors', function () {
    $this->postJson('/coverage-check', ['postcode' => 'nope'])->assertUnprocessable()->assertJsonValidationErrors(['postcode' => 'full UK postcode']);
    // Long input gets the helpful message too, not a generic length error.
    $this->postJson('/coverage-check', ['postcode' => 'not a postcode at all'])->assertUnprocessable()->assertJsonValidationErrors(['postcode' => 'full UK postcode']);

    fakeServices(['postcodes' => Http::response([], 404)]);
    $this->postJson('/coverage-check', ['postcode' => 'LU1 9ZZ'])->assertUnprocessable()->assertJsonValidationErrors(['postcode' => 'could not find']);
});

test('the checker is rate limited', function () {
    foreach (range(1, 30) as $i) {
        $this->postJson('/coverage-check', ['postcode' => 'LU1 1AA'])->assertOk();
    }

    $this->postJson('/coverage-check', ['postcode' => 'LU1 1AA'])->assertTooManyRequests();
});

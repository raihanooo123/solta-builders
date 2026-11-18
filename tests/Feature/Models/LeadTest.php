<?php

use App\Enums\LeadStatus;
use App\Models\Lead;

test('a new lead gets a reference and starts as new', function () {
    $this->travelTo(now()->setDate(2026, 11, 17));

    $lead = Lead::factory()->create(['status' => LeadStatus::New]);

    expect($lead->reference)->toMatch('/^SB-2611-[2-9A-HJ-NP-Z]{5}$/')
        ->and($lead->refresh()->status)->toBe(LeadStatus::New);
});

test('postcodes are stored in standard format', function (string $input, string $expected) {
    $lead = Lead::factory()->create(['postcode' => $input]);

    expect($lead->postcode)->toBe($expected);
})->with([
    'lower case without space' => ['lu12ab', 'LU1 2AB'],
    'extra spaces' => [' sw1a  1aa ', 'SW1A 1AA'],
    'already formatted' => ['AL1 3XY', 'AL1 3XY'],
]);

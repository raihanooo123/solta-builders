<?php

use App\Actions\Site\BuildTrustSummary;
use App\Models\Accreditation;
use App\Models\InsurancePolicy;
use App\Models\Testimonial;

test('only current, published accreditations and insurance are included', function () {
    $this->freezeTime();
    Accreditation::factory()->create(['name' => 'Current scheme']);
    Accreditation::factory()->expired()->create(['name' => 'Lapsed scheme']);
    Accreditation::factory()->create(['name' => 'Hidden scheme', 'is_published' => false]);
    InsurancePolicy::factory()->create(['cover_amount' => 5_000_000]);
    InsurancePolicy::factory()->expired()->create(['cover_amount' => 10_000_000]);

    $summary = app(BuildTrustSummary::class)->handle();

    expect(collect($summary->accreditations)->pluck('name')->all())->toBe(['Current scheme'])
        ->and(collect($summary->insurance)->pluck('cover')->all())->toBe(['£5m']);
});

test('the rating averages published reviews that have a rating', function () {
    Testimonial::factory()->create(['rating' => 5]);
    Testimonial::factory()->create(['rating' => 4]);
    Testimonial::factory()->create(['rating' => null]);
    Testimonial::factory()->create(['rating' => 1, 'is_published' => false]);

    $summary = app(BuildTrustSummary::class)->handle();

    expect($summary->averageRating)->toBe(4.5)
        ->and($summary->reviewCount)->toBe(2);
});

test('no rating is claimed when there are no reviews', function () {
    $summary = app(BuildTrustSummary::class)->handle();

    expect($summary->averageRating)->toBeNull()
        ->and($summary->reviewCount)->toBe(0)
        ->and($summary->accreditations)->toBe([])
        ->and($summary->insurance)->toBe([])
        ->and($summary->coverageLabel)->toBe('London & the Home Counties');
});

test('cover amounts are shortened', function (float $amount, string $expected) {
    expect(BuildTrustSummary::formatCover($amount))->toBe($expected);
})->with([
    'whole millions' => [5_000_000, '£5m'],
    'fractional millions' => [2_500_000, '£2.5m'],
    'thousands' => [500_000, '£500k'],
    'small amounts' => [750, '£750'],
]);

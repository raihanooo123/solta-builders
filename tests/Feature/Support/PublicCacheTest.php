<?php

use App\Models\Service;
use App\Settings\SiteSettings;
use App\Support\PublicCache;

test('saving a content model invalidates cached public queries', function () {
    PublicCache::remember('services', fn () => 'stale');

    Service::factory()->create();

    expect(PublicCache::remember('services', fn () => 'fresh'))->toBe('fresh');
});

test('saving settings invalidates cached public queries', function () {
    PublicCache::remember('cta', fn () => 'stale');

    $settings = app(SiteSettings::class);
    $settings->cta_label = 'Request a Quote';
    $settings->save();

    expect(PublicCache::remember('cta', fn () => 'fresh'))->toBe('fresh');
});

test('cached values are reused until something changes', function () {
    PublicCache::remember('services', fn () => 'first');

    expect(PublicCache::remember('services', fn () => 'second'))->toBe('first');
});

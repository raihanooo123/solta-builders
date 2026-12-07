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

test('a new front-end build starts with a fresh cache', function () {
    $manifest = public_path('build/manifest.json');
    $original = is_file($manifest) ? file_get_contents($manifest) : null;
    $build = new ReflectionProperty(PublicCache::class, 'build');

    try {
        PublicCache::remember('services', fn () => 'built by the old release');

        file_put_contents($manifest, '{"deploy":"'.uniqid().'"}');
        $build->setValue(null, null);

        expect(PublicCache::remember('services', fn () => 'fresh'))->toBe('fresh');
    } finally {
        $original === null ? @unlink($manifest) : file_put_contents($manifest, $original);
        $build->setValue(null, null);
    }
});

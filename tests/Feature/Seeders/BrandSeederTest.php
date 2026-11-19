<?php

use App\Jobs\GenerateLogoVariants;
use App\Models\Brand;
use Database\Seeders\BrandSeeder;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    // Logo light/dark versions are covered in BrandTest; skip the heavy job here.
    Queue::fake([GenerateLogoVariants::class]);
});

test('the original logo is attached as the stacked fallback', function () {
    Storage::fake('public');

    $this->seed(BrandSeeder::class);

    $media = Brand::current()->getFirstMedia(Brand::LOGO_STACKED);
    expect($media)->not->toBeNull()
        ->and($media->getCustomProperty('has_opaque_background'))->toBeTrue()
        ->and(file_exists(resource_path(BrandSeeder::FALLBACK_LOGO)))->toBeTrue();

    Queue::assertPushed(GenerateLogoVariants::class, fn (GenerateLogoVariants $job) => $job->mediaId === $media->id);
});

test('seeding never replaces an uploaded logo', function () {
    Storage::fake('public');
    $brand = Brand::query()->create();
    $uploaded = $brand->attachLogo(makeTestPng(200, 100, null, ['x' => 10, 'y' => 10, 'width' => 180, 'height' => 80]), Brand::LOGO_STACKED, preserveOriginal: false);

    $this->seed(BrandSeeder::class);

    expect(Brand::query()->count())->toBe(1)
        ->and(Brand::current()->getFirstMedia(Brand::LOGO_STACKED)->id)->toBe($uploaded->id);
});

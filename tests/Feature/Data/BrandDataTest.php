<?php

use App\Data\BrandData;
use App\Models\Brand;
use Illuminate\Support\Facades\Storage;

test('horizontal and mark fall back to the stacked logo until uploaded', function () {
    Storage::fake('public');
    $brand = Brand::query()->create();
    $brand->attachLogo(makeTestPng(400, 300, [255, 255, 255], ['x' => 50, 'y' => 50, 'width' => 300, 'height' => 200]), Brand::LOGO_STACKED, preserveOriginal: false);

    $data = BrandData::fromBrand($brand->fresh(), 'Solta Builders');

    // The white background is removed for the site; a light version serves dark sections.
    expect($data->stacked->isFallback)->toBeFalse()
        ->and($data->stacked->hasOpaqueBackground)->toBeFalse()
        ->and($data->stacked->darkSrc)->not->toBeNull()
        ->and($data->horizontal->isFallback)->toBeTrue()
        ->and($data->horizontal->src)->toBe($data->stacked->src)
        ->and($data->mark->isFallback)->toBeTrue();
});

test('an uploaded mark is used instead of the fallback', function () {
    Storage::fake('public');
    $brand = Brand::query()->create();
    $brand->attachLogo(makeTestPng(400, 300, [255, 255, 255], ['x' => 50, 'y' => 50, 'width' => 300, 'height' => 200]), Brand::LOGO_STACKED, preserveOriginal: false);
    $brand->attachLogo(makeTestPng(100, 100, null, ['x' => 10, 'y' => 10, 'width' => 80, 'height' => 80]), Brand::LOGO_MARK, preserveOriginal: false);

    $data = BrandData::fromBrand($brand->fresh(), 'Solta Builders');

    expect($data->mark->isFallback)->toBeFalse()
        ->and($data->mark->hasOpaqueBackground)->toBeFalse()
        ->and($data->mark->src)->not->toBe($data->stacked->src);
});

test('logo renditions are cropped to the artwork', function () {
    Storage::fake('public');
    $brand = Brand::query()->create();
    $brand->attachLogo(makeTestPng(1000, 1000, [255, 255, 255], ['x' => 100, 'y' => 400, 'width' => 800, 'height' => 200]), Brand::LOGO_STACKED, preserveOriginal: false);

    $data = BrandData::fromBrand($brand->fresh(), 'Solta Builders');

    // 800×200 artwork + 4% padding (32px) each side = 864×264, so the aspect ratio is no longer square.
    expect($data->stacked->width / $data->stacked->height)->toEqualWithDelta(864 / 264, 0.02);
});

test('every variant is empty when no logo has been uploaded', function () {
    $data = BrandData::fromBrand(new Brand, 'Solta Builders');

    expect([$data->stacked, $data->horizontal, $data->mark])->each->toBeNull()
        ->and($data->name)->toBe('Solta Builders');
});

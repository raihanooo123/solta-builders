<?php

use App\Data\BrandData;
use App\Models\Brand;
use Illuminate\Support\Facades\Storage;

beforeEach(fn () => Storage::fake('public'));

test('a logo on a solid background gets light and dark versions, used on the site', function () {
    $brand = Brand::query()->create();
    $brand->attachLogo(makeTestPng(400, 300, [255, 255, 255], ['x' => 50, 'y' => 50, 'width' => 300, 'height' => 200]), Brand::LOGO_STACKED, preserveOriginal: false);

    expect($brand->getFirstMedia(Brand::LOGO_STACKED.Brand::LIGHT))->not->toBeNull()
        ->and($brand->getFirstMedia(Brand::LOGO_STACKED.Brand::DARK))->not->toBeNull();

    $data = BrandData::fromBrand($brand->fresh(), 'Solta Builders');

    expect($data->stacked->hasOpaqueBackground)->toBeFalse()
        ->and($data->stacked->src)->toContain('-light-')
        ->and($data->stacked->darkSrc)->toContain('-dark-')
        ->and($data->horizontal->isFallback)->toBeTrue()
        ->and($data->horizontal->darkSrc)->toBe($data->stacked->darkSrc);
});

test('uploading a transparent logo removes the generated versions', function () {
    $brand = Brand::query()->create();
    $brand->attachLogo(makeTestPng(400, 300, [255, 255, 255], ['x' => 50, 'y' => 50, 'width' => 300, 'height' => 200]), Brand::LOGO_STACKED, preserveOriginal: false);
    $brand->attachLogo(makeTestPng(400, 300, null, ['x' => 50, 'y' => 50, 'width' => 300, 'height' => 200]), Brand::LOGO_STACKED, preserveOriginal: false);

    $brand->refresh();

    expect($brand->getFirstMedia(Brand::LOGO_STACKED.Brand::LIGHT))->toBeNull()
        ->and($brand->getFirstMedia(Brand::LOGO_STACKED.Brand::DARK))->toBeNull()
        ->and(BrandData::fromBrand($brand, 'Solta Builders')->stacked->darkSrc)->toBeNull();
});

test('the command regenerates versions for existing logos', function () {
    $brand = Brand::query()->create();
    $brand->attachLogo(makeTestPng(400, 300, [255, 255, 255], ['x' => 50, 'y' => 50, 'width' => 300, 'height' => 200]), Brand::LOGO_STACKED, preserveOriginal: false);
    $brand->clearMediaCollection(Brand::LOGO_STACKED.Brand::DARK);

    $this->artisan('solta:logo-variants')->expectsOutputToContain('light and dark versions generated')->assertSuccessful();

    expect($brand->fresh()->getFirstMedia(Brand::LOGO_STACKED.Brand::DARK))->not->toBeNull();
});

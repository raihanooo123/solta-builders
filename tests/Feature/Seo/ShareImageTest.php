<?php

use App\Models\Brand;
use App\Support\PublicCache;
use App\Support\Seo\ShareImage;
use Illuminate\Support\Facades\Storage;

beforeEach(fn () => Storage::fake('public'));

/**
 * RGB of a pixel in a JPEG.
 *
 * @return array{0: int, 1: int, 2: int}
 */
function jpegPixel(string $path, int $x, int $y): array
{
    $image = imagecreatefromjpeg($path);
    $rgb = imagecolorat($image, $x, $y);

    return [($rgb >> 16) & 0xFF, ($rgb >> 8) & 0xFF, $rgb & 0xFF];
}

function closeTo(array $actual, array $expected, int $tolerance = 12): bool
{
    return max(array_map(fn (int $a, int $b): int => abs($a - $b), $actual, $expected)) <= $tolerance;
}

test('uploading a logo generates the 1200×630 emerald share image with the reversed logo', function () {
    $brand = Brand::query()->create();
    // Emerald 300×200 artwork on white: the reversed version turns it white.
    $brand->attachLogo(makeTestPng(400, 300, [255, 255, 255], ['x' => 50, 'y' => 50, 'width' => 300, 'height' => 200]), Brand::LOGO_STACKED, preserveOriginal: false);

    $path = (string) $brand->fresh()?->getFirstMedia(Brand::SHARE_IMAGE_GENERATED)?->getPath();

    expect(getimagesize($path))->toMatchArray([0 => 1200, 1 => 630, 'mime' => 'image/jpeg'])
        ->and(closeTo(jpegPixel($path, 10, 10), [0x00, 0x4A, 0x36]))->toBeTrue('corner is emerald')
        ->and(closeTo(jpegPixel($path, 600, 300), [255, 255, 255]))->toBeTrue('logo is reversed to white')
        ->and(closeTo(jpegPixel($path, 360, 300), [0x00, 0x4A, 0x36]))->toBeTrue('no panel behind a reversed logo')
        ->and(closeTo(jpegPixel($path, 600, 625), [0xB7, 0x86, 0x0B]))->toBeTrue('gold rule along the bottom');

    PublicCache::flush();
    expect(app(ShareImage::class)->current()?->url)->toEndWith('/share-image.jpg');
});

test('a transparent logo (no reversed version) sits on a white panel so it stays legible', function () {
    $brand = Brand::query()->create();
    $brand->attachLogo(makeTestPng(400, 300, null, ['x' => 50, 'y' => 50, 'width' => 300, 'height' => 200]), Brand::LOGO_STACKED, preserveOriginal: false);

    $path = (string) $brand->fresh()?->getFirstMedia(Brand::SHARE_IMAGE_GENERATED)?->getPath();

    expect(closeTo(jpegPixel($path, 600, 300), [0x00, 0x4A, 0x36]))->toBeTrue('logo keeps its colour')
        ->and(closeTo(jpegPixel($path, 360, 300), [255, 255, 255]))->toBeTrue('white panel around it')
        ->and(closeTo(jpegPixel($path, 10, 10), [0x00, 0x4A, 0x36]))->toBeTrue('emerald background');
});

test('without a logo there is no share image', function () {
    $brand = Brand::query()->create();

    expect(ShareImage::regenerateFallback($brand))->toBeFalse()
        ->and(app(ShareImage::class)->current())->toBeNull();
});

test('the logo command also rebuilds the share image', function () {
    $brand = Brand::query()->create();
    $brand->attachLogo(makeTestPng(400, 300, [255, 255, 255], ['x' => 50, 'y' => 50, 'width' => 300, 'height' => 200]), Brand::LOGO_STACKED, preserveOriginal: false);
    $brand->clearMediaCollection(Brand::SHARE_IMAGE_GENERATED);

    $this->artisan('solta:logo-variants')->expectsOutputToContain('Fallback share image generated.')->assertSuccessful();

    expect($brand->fresh()?->getFirstMedia(Brand::SHARE_IMAGE_GENERATED))->not->toBeNull();
});

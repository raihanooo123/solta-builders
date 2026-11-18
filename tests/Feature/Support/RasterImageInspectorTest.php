<?php

use App\Support\RasterImageInspector;

test('the content box surrounds the artwork with padding', function () {
    $path = makeTestPng(200, 100, [255, 255, 255], ['x' => 50, 'y' => 20, 'width' => 100, 'height' => 50]);

    $box = (new RasterImageInspector($path))->contentBox(paddingRatio: 0.1);

    expect($box)->toBe(['x' => 40, 'y' => 10, 'width' => 120, 'height' => 70]);
});

test('there is nothing to trim when the artwork fills the image', function () {
    $path = makeTestPng(100, 100, [255, 255, 255], ['x' => 0, 'y' => 0, 'width' => 100, 'height' => 100]);

    expect((new RasterImageInspector($path))->contentBox())->toBeNull();
});

test('a transparent border is trimmed too', function () {
    $path = makeTestPng(100, 100, null, ['x' => 30, 'y' => 30, 'width' => 40, 'height' => 40]);

    expect((new RasterImageInspector($path))->contentBox(paddingRatio: 0))
        ->toBe(['x' => 30, 'y' => 30, 'width' => 40, 'height' => 40]);
});

test('an image is flagged as having a solid background only when its corners are opaque', function (?array $background, bool $expected) {
    $path = makeTestPng(60, 60, $background, ['x' => 20, 'y' => 20, 'width' => 20, 'height' => 20]);

    expect((new RasterImageInspector($path))->hasOpaqueBackground())->toBe($expected);
})->with([
    'white background' => [[255, 255, 255], true],
    'transparent background' => [null, false],
]);

test('an unreadable file is rejected', function () {
    $path = tempnam(sys_get_temp_dir(), 'txt');
    file_put_contents($path, 'not an image');

    new RasterImageInspector($path);
})->throws(InvalidArgumentException::class);

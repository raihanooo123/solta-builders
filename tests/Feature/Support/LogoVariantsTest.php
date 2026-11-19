<?php

use App\Support\LogoVariants;

/**
 * A white image with a dark green block and a gold block, like the logo.
 */
function brandLikePng(): string
{
    $image = imagecreatetruecolor(60, 20);
    imagefill($image, 0, 0, imagecolorallocate($image, 254, 254, 254));
    imagefilledrectangle($image, 5, 5, 24, 14, imagecolorallocate($image, 0, 74, 54));     // logo green
    imagefilledrectangle($image, 35, 5, 54, 14, imagecolorallocate($image, 183, 134, 11)); // logo gold
    $path = tempnam(sys_get_temp_dir(), 'brand-').'.png';
    imagepng($image, $path);

    return $path;
}

/**
 * @return array{red: int, green: int, blue: int, alpha: int}
 */
function pixel(string $path, int $x, int $y): array
{
    $image = imagecreatefrompng($path);

    return imagecolorsforindex($image, imagecolorat($image, $x, $y));
}

test('the white background becomes fully transparent and the artwork keeps its colours', function () {
    $paths = LogoVariants::make(brandLikePng());

    expect(pixel($paths['light'], 1, 1)['alpha'])->toBe(127)
        ->and(pixel($paths['light'], 10, 10))->toBe(['red' => 0, 'green' => 74, 'blue' => 54, 'alpha' => 0])
        ->and(pixel($paths['light'], 40, 10))->toBe(['red' => 183, 'green' => 134, 'blue' => 11, 'alpha' => 0]);
});

test('the dark version turns green parts white and keeps the gold', function () {
    $paths = LogoVariants::make(brandLikePng());

    expect(pixel($paths['dark'], 1, 1)['alpha'])->toBe(127)
        ->and(pixel($paths['dark'], 10, 10))->toBe(['red' => 255, 'green' => 255, 'blue' => 255, 'alpha' => 0])
        ->and(pixel($paths['dark'], 40, 10))->toBe(['red' => 183, 'green' => 134, 'blue' => 11, 'alpha' => 0]);
});

test('the trim box crops the variants', function () {
    $paths = LogoVariants::make(brandLikePng(), ['x' => 5, 'y' => 5, 'width' => 50, 'height' => 10]);

    expect(getimagesize($paths['light'])[0])->toBe(50)
        ->and(getimagesize($paths['light'])[1])->toBe(10);
});

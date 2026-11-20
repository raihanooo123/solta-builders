<?php

namespace App\Support\Seo;

use App\Models\Brand;
use GdImage;
use RuntimeException;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * The fallback social sharing image: 1200×630 brand emerald with the logo
 * centred. Uses the reversed (light-on-dark) logo when one exists; otherwise
 * the logo sits on a white panel so it stays legible. Replaced on the site by
 * an uploaded share image when there is one.
 */
final class ShareImageGenerator
{
    public const int WIDTH = 1200;

    public const int HEIGHT = 630;

    /** Brand emerald (#004A36) and gold (#B7860B), as in resources/css/app.css. */
    private const array EMERALD = [0x00, 0x4A, 0x36];

    private const array GOLD = [0xB7, 0x86, 0x0B];

    /**
     * Path of a new JPEG (caller deletes it), or null when there is no logo.
     */
    public static function make(Brand $brand): ?string
    {
        [$logo, $onPanel] = self::pickLogo($brand);

        if ($logo === null) {
            return null;
        }

        $path = $logo->hasGeneratedConversion('w1280') ? $logo->getPath('w1280') : $logo->getPath();
        $source = @imagecreatefromstring((string) @file_get_contents($path));

        if ($source === false) {
            throw new RuntimeException("Cannot read logo [{$path}].");
        }

        $canvas = imagecreatetruecolor(self::WIDTH, self::HEIGHT);
        imagefill($canvas, 0, 0, self::colour($canvas, self::EMERALD));

        // Thin gold rule along the bottom, as in the site's emerald bands.
        imagefilledrectangle($canvas, 0, self::HEIGHT - 12, self::WIDTH, self::HEIGHT, self::colour($canvas, self::GOLD));

        $isWide = imagesx($source) >= imagesy($source) * 1.6;
        [$boxWidth, $boxHeight] = $isWide ? [840, 300] : [440, 420];

        $scale = min($boxWidth / imagesx($source), $boxHeight / imagesy($source));
        $width = max(1, (int) round(imagesx($source) * $scale));
        $height = max(1, (int) round(imagesy($source) * $scale));
        $x = intdiv(self::WIDTH - $width, 2);
        $y = intdiv(self::HEIGHT - 12 - $height, 2);

        if ($onPanel) {
            $padding = 40;
            imagefilledrectangle($canvas, $x - $padding, $y - $padding, $x + $width + $padding, $y + $height + $padding, self::colour($canvas, [0xFF, 0xFF, 0xFF]));
        }

        imagealphablending($canvas, true);
        imagecopyresampled($canvas, $source, $x, $y, 0, 0, $width, $height, imagesx($source), imagesy($source));

        $file = tempnam(sys_get_temp_dir(), 'share-').'.jpg';
        imagejpeg($canvas, $file, 88);

        return $file;
    }

    /**
     * @return array{0: Media|null, 1: bool} the logo, and whether it needs a white panel
     */
    private static function pickLogo(Brand $brand): array
    {
        foreach ([Brand::LOGO_HORIZONTAL, Brand::LOGO_STACKED] as $collection) {
            $reversed = $brand->getFirstMedia($collection.Brand::DARK);

            if ($reversed !== null) {
                return [$reversed, false];
            }
        }

        foreach ([Brand::LOGO_HORIZONTAL, Brand::LOGO_STACKED] as $collection) {
            $original = $brand->getFirstMedia($collection);

            if ($original !== null) {
                return [$original, true];
            }
        }

        return [null, false];
    }

    /**
     * @param  array{0: int<0, 255>, 1: int<0, 255>, 2: int<0, 255>}  $rgb
     */
    private static function colour(GdImage $image, array $rgb): int
    {
        $colour = imagecolorallocate($image, $rgb[0], $rgb[1], $rgb[2]);

        if ($colour === false) {
            throw new RuntimeException('Cannot allocate a colour.');
        }

        return $colour;
    }
}

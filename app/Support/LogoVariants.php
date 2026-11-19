<?php

namespace App\Support;

use RuntimeException;

/**
 * Generates two variants of a logo supplied on a solid white background:
 *
 * - light: the white background removed ("colour to alpha"), so the logo sits
 *   directly on paper, sunken and white sections;
 * - dark: the same, with the green and dark parts turned white and the gold
 *   kept, so it stays visible on emerald and charcoal sections.
 *
 * Near-white pixels become transparent; solid artwork keeps its exact colour;
 * anti-aliased edges in between are partly transparent. These are stand-ins generated from the original file: replace
 * them with designer-supplied transparent and reversed logos when available.
 */
final class LogoVariants
{
    /** Pixels within this distance of pure white (0–1) are treated as background. */
    private const float BACKGROUND_TOLERANCE = 0.08;

    /** From this distance from white, a pixel is solid artwork: exact colour, fully opaque. */
    private const float SOLID_FROM = 0.5;

    /**
     * @param  array{x: int, y: int, width: int, height: int}|null  $trim  crop box (from RasterImageInspector)
     * @return array{light: string, dark: string} paths of two new PNG files (caller deletes them)
     */
    public static function make(string $path, ?array $trim = null): array
    {
        $source = @imagecreatefromstring((string) file_get_contents($path));

        if ($source === false) {
            throw new RuntimeException("Cannot read image [{$path}].");
        }

        // Read colours as packed RGB integers (palette images would return indexes).
        imagepalettetotruecolor($source);

        $x0 = $trim['x'] ?? 0;
        $y0 = $trim['y'] ?? 0;
        $width = $trim['width'] ?? imagesx($source);
        $height = $trim['height'] ?? imagesy($source);

        if ($width < 1 || $height < 1) {
            throw new RuntimeException("Logo [{$path}] has no area to process.");
        }

        $light = self::canvas($width, $height);
        $dark = self::canvas($width, $height);

        $tolerance = (int) round(self::BACKGROUND_TOLERANCE * 255);
        $solid = (int) round(self::SOLID_FROM * 255);
        $white = 0xFFFFFF;

        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $rgb = imagecolorat($source, $x0 + $x, $y0 + $y);
                $r = ($rgb >> 16) & 0xFF;
                $g = ($rgb >> 8) & 0xFF;
                $b = $rgb & 0xFF;

                // Distance from white, 0–255. Background is skipped (canvases start transparent).
                $distance = max(255 - $r, 255 - $g, 255 - $b);

                if ($distance <= $tolerance) {
                    continue;
                }

                if ($distance >= $solid) {
                    // Solid artwork: original colour, fully opaque.
                    [$R, $G, $B, $alpha] = [$r, $g, $b, 0];
                } else {
                    // Anti-aliased edge: partly transparent, colour recovered from the white blend.
                    $opacity = ($distance - $tolerance) / ($solid - $tolerance);
                    $unblend = fn (int $value): int => (int) max(0, min(255, round(255 - (255 - $value) / $opacity)));
                    [$R, $G, $B] = [$unblend($r), $unblend($g), $unblend($b)];
                    $alpha = (int) round(127 - $opacity * 127); // GD: 0 opaque … 127 transparent
                }

                imagesetpixel($light, $x, $y, ($alpha << 24) | ($R << 16) | ($G << 8) | $B);

                // Gold stays gold; green and dark neutrals become white.
                $colour = ($R > $B + 40 && $R >= $G) ? (($R << 16) | ($G << 8) | $B) : $white;
                imagesetpixel($dark, $x, $y, ($alpha << 24) | $colour);
            }
        }

        $paths = [
            'light' => self::temporaryPath('light'),
            'dark' => self::temporaryPath('dark'),
        ];

        imagepng($light, $paths['light'], 9);
        imagepng($dark, $paths['dark'], 9);

        return $paths;
    }

    /**
     * A fully transparent truecolour canvas.
     *
     * @param  int<1, max>  $width
     * @param  int<1, max>  $height
     */
    private static function canvas(int $width, int $height): \GdImage
    {
        $canvas = imagecreatetruecolor($width, $height);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);

        if ($transparent === false) {
            throw new RuntimeException('Cannot allocate a transparent colour.');
        }

        imagefill($canvas, 0, 0, $transparent);

        return $canvas;
    }

    private static function temporaryPath(string $suffix): string
    {
        return tempnam(sys_get_temp_dir(), "logo-{$suffix}-").'.png';
    }
}

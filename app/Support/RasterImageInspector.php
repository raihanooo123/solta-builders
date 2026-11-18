<?php

namespace App\Support;

use GdImage;
use InvalidArgumentException;

/**
 * Reads basic facts about a PNG/JPEG/WebP file using GD.
 */
class RasterImageInspector
{
    private GdImage $image;

    private int $width;

    private int $height;

    /**
     * @param  int  $tolerance  How far (0–255 per channel) a pixel may be from the background and still count as background.
     */
    public function __construct(string $path, private int $tolerance = 20)
    {
        $contents = @file_get_contents($path);
        $image = $contents === false ? false : @imagecreatefromstring($contents);

        if ($image === false) {
            throw new InvalidArgumentException("Unable to read image [{$path}].");
        }

        $this->image = $image;
        $this->width = imagesx($image);
        $this->height = imagesy($image);
    }

    /**
     * True when all four corners are fully opaque, i.e. the artwork sits on a solid panel.
     */
    public function hasOpaqueBackground(): bool
    {
        foreach ($this->corners() as [$x, $y]) {
            if ($this->alphaAt($x, $y) > 0) {
                return false;
            }
        }

        return true;
    }

    /**
     * The box around the artwork, ignoring a uniform (or transparent) border, with padding added.
     * Returns null when there is nothing to trim.
     *
     * @return array{x: int, y: int, width: int, height: int}|null
     */
    public function contentBox(float $paddingRatio = 0.04): ?array
    {
        [$bgRed, $bgGreen, $bgBlue] = $this->rgbAt(0, 0);

        $minX = $this->width;
        $minY = $this->height;
        $maxX = -1;
        $maxY = -1;

        for ($y = 0; $y < $this->height; $y++) {
            for ($x = 0; $x < $this->width; $x++) {
                if ($this->isBackground($x, $y, $bgRed, $bgGreen, $bgBlue)) {
                    continue;
                }

                $minX = min($minX, $x);
                $maxX = max($maxX, $x);
                $minY = min($minY, $y);
                $maxY = max($maxY, $y);
            }
        }

        if ($maxX < 0) {
            return null;
        }

        $padding = (int) round(max($maxX - $minX, $maxY - $minY) * $paddingRatio);
        $x = max(0, $minX - $padding);
        $y = max(0, $minY - $padding);
        $width = min($this->width, $maxX + $padding + 1) - $x;
        $height = min($this->height, $maxY + $padding + 1) - $y;

        if ($width === $this->width && $height === $this->height) {
            return null;
        }

        return ['x' => $x, 'y' => $y, 'width' => $width, 'height' => $height];
    }

    /**
     * @return array{0: int, 1: int}
     */
    public function dimensions(): array
    {
        return [$this->width, $this->height];
    }

    private function isBackground(int $x, int $y, int $bgRed, int $bgGreen, int $bgBlue): bool
    {
        if ($this->alphaAt($x, $y) >= 120) {
            return true;
        }

        [$red, $green, $blue] = $this->rgbAt($x, $y);

        return abs($red - $bgRed) <= $this->tolerance
            && abs($green - $bgGreen) <= $this->tolerance
            && abs($blue - $bgBlue) <= $this->tolerance;
    }

    /**
     * @return array{0: int, 1: int, 2: int}
     */
    private function rgbAt(int $x, int $y): array
    {
        $colour = imagecolorsforindex($this->image, (int) imagecolorat($this->image, $x, $y));

        return [$colour['red'], $colour['green'], $colour['blue']];
    }

    /**
     * GD alpha: 0 = opaque, 127 = fully transparent.
     */
    private function alphaAt(int $x, int $y): int
    {
        return imagecolorsforindex($this->image, (int) imagecolorat($this->image, $x, $y))['alpha'];
    }

    /**
     * @return list<array{0: int, 1: int}>
     */
    private function corners(): array
    {
        return [[0, 0], [$this->width - 1, 0], [0, $this->height - 1], [$this->width - 1, $this->height - 1]];
    }
}

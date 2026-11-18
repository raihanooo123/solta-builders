<?php

namespace App\Data\Home;

use Spatie\LaravelData\Data;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A responsive image. `alt` is empty for decorative images.
 */
#[TypeScript]
class ImageData extends Data
{
    public function __construct(
        public string $src,
        public string $srcset,
        public int $width,
        public int $height,
        public string $alt,
    ) {}

    /**
     * From width-named conversions ("w640", "w960", …); null if none exist yet.
     *
     * @param  array<int, int>  $widths
     */
    public static function fromWidths(Media $media, array $widths, string $alt): ?self
    {
        $sources = [];
        $largest = null;

        foreach ($widths as $width) {
            $conversion = "w{$width}";

            if (! $media->hasGeneratedConversion($conversion)) {
                continue;
            }

            $size = @getimagesize($media->getPath($conversion));

            if ($size === false) {
                continue;
            }

            $sources[$size[0]] ??= $media->getUrl($conversion).' '.$size[0].'w';
            $largest = ['url' => $media->getUrl($conversion), 'width' => $size[0], 'height' => $size[1]];
        }

        if ($largest === null) {
            return null;
        }

        return new self($largest['url'], implode(', ', $sources), $largest['width'], $largest['height'], $alt);
    }

    /**
     * A 4:3 card image from the standard "thumb" (400×300) and "card" (800×600) renditions.
     */
    public static function card(Media $media, string $alt): ?self
    {
        if (! $media->hasGeneratedConversion('card')) {
            return null;
        }

        $srcset = $media->getUrl('card').' 800w';

        if ($media->hasGeneratedConversion('thumb')) {
            $srcset = $media->getUrl('thumb').' 400w, '.$srcset;
        }

        return new self($media->getUrl('card'), $srcset, 800, 600, $alt);
    }
}

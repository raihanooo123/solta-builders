<?php

namespace App\Data\Home;

use Spatie\LaravelData\Data;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A responsive image. `alt` is empty for decorative images.
 *
 * `phoneSrcset` (candidates up to 640px) and `phoneSizes` are set for images
 * rendered as <picture>, so phones up to 639px wide can only choose a small
 * file, even on 3x screens. `sizes` describes the slot on larger screens.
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
        public ?string $sizes = null,
        public ?string $phoneSrcset = null,
        public ?string $phoneSizes = null,
    ) {}

    /** Widths at or below this go in the phone source. */
    public const int PHONE_MAX_WIDTH = 640;

    /**
     * Phone-only candidates, plus the slot sizes used by <picture> and preloads.
     */
    public function withSlots(string $sizes, string $phoneSizes): self
    {
        $phone = array_values(array_filter(
            array_map('trim', explode(',', $this->srcset)),
            fn (string $candidate): bool => (int) preg_replace('/.*\s(\d+)w$/', '$1', $candidate) <= self::PHONE_MAX_WIDTH,
        ));

        return new self(
            $this->src, $this->srcset, $this->width, $this->height, $this->alt,
            sizes: $sizes,
            phoneSrcset: $phone === [] ? null : implode(', ', $phone),
            phoneSizes: $phone === [] ? null : $phoneSizes,
        );
    }

    /**
     * Preload hints matching the <picture> sources: phones preload only the
     * small set; larger screens the full set.
     *
     * @return list<array{srcset: string, sizes: string, media: string|null}>
     */
    public function preloads(): array
    {
        if ($this->phoneSrcset === null) {
            return [['srcset' => $this->srcset, 'sizes' => $this->sizes ?? '100vw', 'media' => null]];
        }

        return [
            ['srcset' => $this->phoneSrcset, 'sizes' => (string) $this->phoneSizes, 'media' => '(max-width: 639px)'],
            ['srcset' => $this->srcset, 'sizes' => $this->sizes ?? '100vw', 'media' => '(min-width: 640px)'],
        ];
    }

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

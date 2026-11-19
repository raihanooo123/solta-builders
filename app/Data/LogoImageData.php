<?php

namespace App\Data;

use App\Models\Brand;
use Spatie\LaravelData\Data;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class LogoImageData extends Data
{
    public function __construct(
        public string $src,
        public string $srcset,
        public int $width,
        public int $height,
        /** The file has a solid background, so it needs a white panel on dark sections. */
        public bool $hasOpaqueBackground,
        /** True when this variant has not been uploaded and the stacked logo is standing in. */
        public bool $isFallback,
        /** Light version for emerald and charcoal sections, when there is one. */
        public ?string $darkSrc = null,
        public ?string $darkSrcset = null,
    ) {}

    /**
     * A logo collection as shown on the site: its generated light version (if
     * any) on light sections, and its dark version on emerald and charcoal.
     */
    public static function forCollection(Brand $brand, string $collection, bool $isFallback = false): ?self
    {
        $logo = $brand->getFirstMedia($collection);

        if ($logo === null) {
            return null;
        }

        $light = $brand->getFirstMedia($collection.Brand::LIGHT);
        $dark = $brand->getFirstMedia($collection.Brand::DARK);
        $data = self::fromMedia($light ?? $logo, $isFallback);

        if ($dark === null) {
            return $data;
        }

        $darkData = self::fromMedia($dark);

        return new self(
            $data->src, $data->srcset, $data->width, $data->height, $data->hasOpaqueBackground, $data->isFallback,
            darkSrc: $darkData->src,
            darkSrcset: $darkData->srcset,
        );
    }

    public static function fromMedia(Media $media, bool $isFallback = false): self
    {
        $sources = [];
        $width = 0;
        $height = 0;

        foreach (Brand::LOGO_WIDTHS as $targetWidth) {
            $conversion = "w{$targetWidth}";

            if (! $media->hasGeneratedConversion($conversion)) {
                continue;
            }

            $size = @getimagesize($media->getPath($conversion));

            if ($size === false) {
                continue;
            }

            // Renditions never upscale, so small sources can produce repeated widths.
            $sources[$size[0]] ??= $media->getUrl($conversion).' '.$size[0].'w';
            [$width, $height] = [$size[0], $size[1]];
        }

        return new self(
            src: $sources === [] ? $media->getUrl() : $media->getUrl('w640'),
            srcset: implode(', ', $sources),
            width: $width,
            height: $height,
            hasOpaqueBackground: (bool) $media->getCustomProperty('has_opaque_background', false),
            isFallback: $isFallback,
        );
    }
}

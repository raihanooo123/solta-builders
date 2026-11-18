<?php

namespace App\Models;

use App\Models\Concerns\FlushesPublicCache;
use App\Support\RasterImageInspector;
use Illuminate\Database\Eloquent\Model;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Single-row owner of the logo files for CompanySettings.
 *
 * Settings classes are not Eloquent models, so they cannot own media directly; this model
 * holds the logo variants and CompanySettings::brand() returns it.
 *
 * Raster uploads carry two custom properties set by attachLogo():
 * - `trim`: {x, y, width, height} box around the artwork, applied when generating renditions
 * - `has_opaque_background`: true when the file has a solid (e.g. white) background
 */
class Brand extends Model implements HasMedia
{
    use FlushesPublicCache, InteractsWithMedia;

    public const string LOGO_STACKED = 'logo_stacked';

    public const string LOGO_HORIZONTAL = 'logo_horizontal';

    public const string LOGO_MARK = 'logo_mark';

    /** Widths (px) generated for each logo; also used to build srcset. */
    public const array LOGO_WIDTHS = [160, 320, 640, 1280];

    public static function current(): self
    {
        return static::query()->oldest('id')->first() ?? new self;
    }

    public function registerMediaCollections(): void
    {
        foreach ([self::LOGO_STACKED, self::LOGO_HORIZONTAL, self::LOGO_MARK] as $collection) {
            $this->addMediaCollection($collection)
                ->singleFile()
                ->acceptsMimeTypes(['image/png', 'image/webp', 'image/jpeg']);
        }
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        /** @var array{x: int, y: int, width: int, height: int}|null $trim */
        $trim = $media?->getCustomProperty('trim');

        foreach (self::LOGO_WIDTHS as $width) {
            $conversion = $this->addMediaConversion("w{$width}")->nonQueued();

            if ($trim !== null) {
                $conversion->manualCrop($trim['width'], $trim['height'], $trim['x'], $trim['y']);
            }

            $conversion->fit(Fit::Max, $width, $width * 4)->format('webp');
        }
    }

    /**
     * Store a logo file in the given collection, recording its trim box and background.
     */
    public function attachLogo(string $path, string $collection, bool $preserveOriginal = true): Media
    {
        $inspector = new RasterImageInspector($path);

        $adder = $this->addMedia($path)->withCustomProperties([
            'trim' => $inspector->contentBox(),
            'has_opaque_background' => $inspector->hasOpaqueBackground(),
        ]);

        if ($preserveOriginal) {
            $adder->preservingOriginal();
        }

        return $adder->toMediaCollection($collection);
    }
}

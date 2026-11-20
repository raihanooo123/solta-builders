<?php

namespace App\Models;

use App\Jobs\GenerateLogoVariants;
use App\Models\Concerns\FlushesPublicCache;
use App\Support\LogoVariants;
use App\Support\RasterImageInspector;
use App\Support\Seo\ShareImageGenerator;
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
 *
 * A logo with a solid background also gets two generated companions (see
 * LogoVariants): `{collection}_light` (background removed) and `{collection}_dark`
 * (light version for emerald/charcoal sections), built by the queued
 * GenerateLogoVariants job. Uploading a logo that already has transparency
 * removes them.
 */
class Brand extends Model implements HasMedia
{
    use FlushesPublicCache, InteractsWithMedia;

    public const string LOGO_STACKED = 'logo_stacked';

    public const string LOGO_HORIZONTAL = 'logo_horizontal';

    public const string LOGO_MARK = 'logo_mark';

    /** Social sharing image uploaded in the admin (cropped to 1200×630 as "og"). */
    public const string SHARE_IMAGE = 'share_image';

    /** Fallback sharing image generated from the logo (see ShareImageGenerator). */
    public const string SHARE_IMAGE_GENERATED = 'share_image_generated';

    /** Suffixes of the generated companions of each logo collection. */
    public const string LIGHT = '_light';

    public const string DARK = '_dark';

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

            foreach ([self::LIGHT, self::DARK] as $suffix) {
                $this->addMediaCollection($collection.$suffix)
                    ->singleFile()
                    ->acceptsMimeTypes(['image/png']);
            }
        }

        $this->addMediaCollection(self::SHARE_IMAGE)
            ->singleFile()
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);

        $this->addMediaCollection(self::SHARE_IMAGE_GENERATED)
            ->singleFile()
            ->acceptsMimeTypes(['image/jpeg']);
    }

    /**
     * @return list<string>
     */
    public static function logoCollections(): array
    {
        $collections = [];

        foreach ([self::LOGO_STACKED, self::LOGO_HORIZONTAL, self::LOGO_MARK] as $collection) {
            array_push($collections, $collection, $collection.self::LIGHT, $collection.self::DARK);
        }

        return $collections;
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        /** @var array{x: int, y: int, width: int, height: int}|null $trim */
        $trim = $media?->getCustomProperty('trim');

        foreach (self::LOGO_WIDTHS as $width) {
            $conversion = $this->addMediaConversion("w{$width}")
                ->performOnCollections(...self::logoCollections())
                ->nonQueued();

            if ($trim !== null) {
                $conversion->manualCrop($trim['width'], $trim['height'], $trim['x'], $trim['y']);
            }

            $conversion->fit(Fit::Max, $width, $width * 4)->format('webp');
        }

        // JPEG: the most widely accepted format for link previews.
        $this->addMediaConversion('og')
            ->performOnCollections(self::SHARE_IMAGE)
            ->nonQueued()
            ->fit(Fit::Crop, ShareImageGenerator::WIDTH, ShareImageGenerator::HEIGHT)
            ->format('jpg')
            ->quality(85);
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

        $media = $adder->toMediaCollection($collection);
        GenerateLogoVariants::dispatch($media->id)->afterCommit();

        return $media;
    }

    /**
     * (Re)generate the light and dark companions for a logo with a solid
     * background, or remove them if the logo is already transparent.
     */
    public function syncVariants(Media $logo): void
    {
        $collection = $logo->collection_name;

        if (! $logo->getCustomProperty('has_opaque_background')) {
            $this->clearMediaCollection($collection.self::LIGHT);
            $this->clearMediaCollection($collection.self::DARK);

            return;
        }

        /** @var array{x: int, y: int, width: int, height: int}|null $trim */
        $trim = $logo->getCustomProperty('trim');
        $paths = LogoVariants::make($logo->getPath(), $trim);

        foreach (['light' => self::LIGHT, 'dark' => self::DARK] as $key => $suffix) {
            $this->addMedia($paths[$key])
                ->usingFileName(pathinfo($logo->file_name, PATHINFO_FILENAME)."-{$key}.png")
                ->withCustomProperties(['trim' => null, 'has_opaque_background' => false, 'generated_from' => $logo->id])
                ->toMediaCollection($collection.$suffix);
        }
    }
}

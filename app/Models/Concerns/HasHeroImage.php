<?php

namespace App\Models\Concerns;

use App\Data\ShareImageData;
use App\Support\OwnershipWording;
use App\Support\Seo\ShareImageGenerator;
use InvalidArgumentException;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * A hero image (collection "hero") with the site's honesty rules: a recorded
 * source or licence and descriptive alt text are required, and unless it is
 * flagged as our own work, its alt text and caption must not present it as
 * ours. An image breaking those rules (e.g. edited later) is not shown.
 *
 * The model must use InteractsWithMedia, register the "hero" collection and
 * call registerHeroConversions().
 */
trait HasHeroImage
{
    /** Fixed widths; phones are offered only those up to 640 (see ImageData). */
    public const array HERO_WIDTHS = [480, 640, 960, 1280, 1600];

    protected function registerHeroConversions(): void
    {
        foreach (self::HERO_WIDTHS as $width) {
            $this->addMediaConversion("w{$width}")
                ->performOnCollections('hero')
                ->fit(Fit::Max, $width, $width)
                ->format('webp')
                ->quality(75);
        }

        // Link previews (og:image): 1200×630 JPEG.
        $this->addMediaConversion('og')
            ->performOnCollections('hero')
            ->fit(Fit::Crop, ShareImageGenerator::WIDTH, ShareImageGenerator::HEIGHT)
            ->format('jpg')
            ->quality(82);
    }

    /**
     * The hero image as the page's sharing image, once its "og" rendition
     * exists (hero images added before it: media-library:regenerate --only=og).
     */
    public function heroShareImage(): ?ShareImageData
    {
        $media = $this->heroImage();

        if ($media === null || ! $media->hasGeneratedConversion('og')) {
            return null;
        }

        return new ShareImageData(
            url: $media->getFullUrl('og'),
            width: ShareImageGenerator::WIDTH,
            height: ShareImageGenerator::HEIGHT,
            alt: (string) $media->getCustomProperty('alt'),
        );
    }

    public function attachHeroImage(string $path, string $source, string $alt, bool $isOwnWork = false, ?string $caption = null): Media
    {
        if (blank($source) || blank($alt)) {
            throw new InvalidArgumentException('A hero image needs its source or licence and descriptive alt text.');
        }

        if (! $isOwnWork && (OwnershipWording::claimsOwnership($alt) || OwnershipWording::claimsOwnership($caption))) {
            throw new InvalidArgumentException('Alt text and caption must not present an image as our work unless it is our own work.');
        }

        return $this->addMedia($path)
            ->preservingOriginal()
            ->withCustomProperties([
                'source' => trim($source),
                'alt' => trim($alt),
                'caption' => filled($caption) ? trim((string) $caption) : null,
                'is_own_work' => $isOwnWork,
            ])
            ->toMediaCollection('hero');
    }

    /**
     * The hero image, only if it meets the rules above.
     */
    public function heroImage(): ?Media
    {
        $media = $this->getFirstMedia('hero');

        if ($media === null || blank($media->getCustomProperty('source')) || blank($media->getCustomProperty('alt'))) {
            return null;
        }

        $ownWork = (bool) $media->getCustomProperty('is_own_work', false);

        if (! $ownWork && (OwnershipWording::claimsOwnership($media->getCustomProperty('alt')) || OwnershipWording::claimsOwnership($media->getCustomProperty('caption')))) {
            return null;
        }

        return $media;
    }
}

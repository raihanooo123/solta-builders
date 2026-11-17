<?php

namespace App\Models\Concerns;

use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Media library support with standard WebP renditions for public imagery.
 */
trait InteractsWithImageMedia
{
    use InteractsWithMedia;

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')
            ->fit(Fit::Crop, 400, 300)
            ->format('webp');

        $this->addMediaConversion('card')
            ->fit(Fit::Crop, 800, 600)
            ->format('webp');

        $this->addMediaConversion('large')
            ->withResponsiveImages()
            ->fit(Fit::Max, 1920, 1280)
            ->format('webp');
    }
}

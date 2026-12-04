<?php

namespace App\Models\Concerns;

use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Project and before/after images: the standard renditions plus fixed
 * widths for the bento grid, gallery, lightbox and slider (see ImageData).
 */
trait HasPortfolioImages
{
    use InteractsWithImageMedia {
        registerMediaConversions as registerStandardConversions;
    }

    /** Widths offered in srcset; phones get only the two smallest. */
    public const array PORTFOLIO_WIDTHS = [480, 640, 960, 1280, 1600];

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->registerStandardConversions($media);

        foreach (self::PORTFOLIO_WIDTHS as $width) {
            $this->addMediaConversion("w{$width}")
                ->fit(Fit::Max, $width, $width)
                ->format('webp')
                ->quality(75);
        }
    }
}

<?php

namespace App\Jobs;

use App\Models\Brand;
use App\Support\Seo\ShareImage;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Builds the light and dark versions of a logo (see Brand::syncVariants), then
 * the fallback share image. Queued
 * because it processes the full image and creates eight renditions; until it
 * has run, the site shows the original logo (on a white panel on dark sections).
 */
class GenerateLogoVariants implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $mediaId) {}

    public function handle(): void
    {
        $logo = Media::query()->find($this->mediaId);

        $brand = $logo?->model;

        if ($logo === null || ! $brand instanceof Brand) {
            return; // replaced or deleted since this was queued
        }

        $brand->syncVariants($logo);

        // The fallback share image uses the reversed logo just generated.
        ShareImage::regenerateFallback($brand);
    }
}

<?php

namespace App\Jobs;

use App\Models\Brand;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Builds the light and dark versions of a logo (see Brand::syncVariants). Queued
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

        if ($logo === null || ! $logo->model instanceof Brand) {
            return; // replaced or deleted since this was queued
        }

        $logo->model->syncVariants($logo);
    }
}

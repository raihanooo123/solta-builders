<?php

namespace App\Data\Portfolio;

use App\Data\Home\ImageData;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A gallery image: `thumb` for the grid, `full` (largest rendition, with its
 * size) for the lightbox.
 */
#[TypeScript]
class GalleryImageData extends Data
{
    public function __construct(
        public ImageData $thumb,
        public string $full,
        public int $width,
        public int $height,
        public string $alt,
        public ?string $caption,
    ) {}
}

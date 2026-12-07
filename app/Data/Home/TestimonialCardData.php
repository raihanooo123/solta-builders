<?php

namespace App\Data\Home;

use App\Data\Portfolio\GalleryImageData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A published review. `verified`: sent by the customer through a personal
 * invite link after their own project. `photos` are only filled on /reviews.
 */
#[TypeScript]
class TestimonialCardData extends Data
{
    /**
     * @param  array<int, GalleryImageData>  $photos
     */
    public function __construct(
        public string $body,
        public string $authorName,
        public ?string $authorLocation,
        public ?int $rating,
        public ?string $sourceLabel,
        public ?string $sourceUrl,
        public ?string $reviewedOn,
        public bool $verified = false,
        public ?string $serviceName = null,
        public ?string $ownerResponse = null,
        #[DataCollectionOf(GalleryImageData::class)]
        public array $photos = [],
    ) {}
}

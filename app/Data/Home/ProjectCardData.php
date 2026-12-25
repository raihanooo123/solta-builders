<?php

namespace App\Data\Home;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * `badge` and `disclosure` are set for anything that isn't Solta's own
 * completed work (earlier team work, or an example), and must be shown.
 * `photosLabel` ("13 photos") and `videoLabel` are shown on grid tiles.
 */
#[TypeScript]
class ProjectCardData extends Data
{
    public function __construct(
        public string $title,
        public string $href,
        public string $summary,
        public ?string $locationLabel,
        public ?string $serviceName,
        public ?string $badge,
        public ?string $disclosure,
        public ?ImageData $image,
        public ?string $photosLabel = null,
        public ?string $videoLabel = null,
    ) {}
}

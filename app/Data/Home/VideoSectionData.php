<?php

namespace App\Data\Home;

use App\Data\Video\VideoData;
use App\Enums\PageSectionType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** A service's tap-to-play video; hidden when the service has none. */
#[TypeScript]
class VideoSectionData extends SectionData
{
    public function __construct(
        public PageSectionType $type,
        public ?string $eyebrow,
        public string $heading,
        public ?string $intro,
        public VideoData $video,
    ) {}
}

<?php

namespace App\Data\Home;

use App\Data\ContactLinkData;
use App\Enums\PageSectionType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * `background` is decorative (empty alt) and shown under a dark overlay.
 * `teaserAction` is where the postcode teaser submits (GET, `postcode`).
 */
#[TypeScript]
class HeroSectionData extends SectionData
{
    public function __construct(
        public PageSectionType $type,
        public ?string $eyebrow,
        public string $heading,
        public ?string $intro,
        public string $tone,
        public ContactLinkData $cta,
        public ?ContactLinkData $phone,
        public ?string $teaserHeading,
        public ?string $teaserAction,
        public ?ImageData $background,
    ) {}
}

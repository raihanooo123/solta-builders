<?php

namespace App\Data\Home;

use App\Data\Protection\ProtectionSummaryData;
use App\Enums\PageSectionType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Guarantees, insurance and memberships. In full on /your-protection; as a
 * compact panel (names only, linking to the full page) elsewhere.
 */
#[TypeScript]
class ProtectionSectionData extends SectionData
{
    public function __construct(
        public PageSectionType $type,
        public ?string $eyebrow,
        public string $heading,
        public ?string $intro,
        public ProtectionSummaryData $protection,
        public bool $compact,
    ) {}
}

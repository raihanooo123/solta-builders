<?php

namespace App\Data\Home;

use App\Data\ContactLinkData;
use App\Data\OpeningHoursData;
use App\Enums\PageSectionType;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Contact page: ways to get in touch (from Company settings), opening hours,
 * the visible location ("Based in Luton"; the registered office is only a
 * legal disclosure in the footer), the quote form and the postcode checker.
 */
#[TypeScript]
class ContactDetailsSectionData extends SectionData
{
    /**
     * @param  array<int, OpeningHoursData>  $openingHours
     */
    public function __construct(
        public PageSectionType $type,
        public ?string $eyebrow,
        public string $heading,
        public ?string $intro,
        public string $basedIn,
        public string $serviceArea,
        public ?ContactLinkData $phone,
        public ?ContactLinkData $whatsapp,
        public ?ContactLinkData $email,
        #[DataCollectionOf(OpeningHoursData::class)]
        public array $openingHours,
        public ContactLinkData $quote,
        /** Where the postcode checker posts (JSON) and its no-JavaScript fallback. */
        public string $checkerAction,
    ) {}
}

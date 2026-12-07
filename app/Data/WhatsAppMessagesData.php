<?php

namespace App\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** Pre-filled WhatsApp wording (see DraftSettings::ENQUIRIES). */
#[TypeScript]
class WhatsAppMessagesData extends Data
{
    public function __construct(
        public string $general,
        /** Contains :service. */
        public string $service,
        /** Contains :postcode; added as a second sentence. */
        public string $postcode,
    ) {}
}

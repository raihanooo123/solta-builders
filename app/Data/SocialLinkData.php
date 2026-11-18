<?php

namespace App\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * `network` is the settings key (e.g. "facebook"); the UI translates it to a label.
 */
#[TypeScript]
class SocialLinkData extends Data
{
    public function __construct(
        public string $network,
        public string $url,
    ) {}
}

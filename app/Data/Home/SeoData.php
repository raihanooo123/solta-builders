<?php

namespace App\Data\Home;

use App\Data\ShareImageData;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Page meta. `title` is the full <title> (no suffix added). The social
 * sharing tags fall back to the title and description, and to the site's
 * share image when the page has no image of its own.
 */
#[TypeScript]
class SeoData extends Data
{
    public function __construct(
        public string $title,
        public ?string $description,
        public string $canonical,
        public bool $noindex = false,
        public ?string $ogTitle = null,
        public ?string $ogDescription = null,
        public ?ShareImageData $image = null,
        /** Open Graph type: "website" (or "article"). */
        public string $type = 'website',
    ) {}
}

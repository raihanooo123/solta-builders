<?php

namespace App\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** og:image for social sharing: absolute URL, size and alt text. */
#[TypeScript]
class ShareImageData extends Data
{
    public function __construct(
        public string $url,
        public int $width,
        public int $height,
        public string $alt,
        public string $mimeType = 'image/jpeg',
    ) {}
}

<?php

namespace App\Data\Home;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A service or area page: hero, main text (sanitised HTML from Markdown) and
 * the enabled template sections in order.
 */
#[TypeScript]
class ServicePageData extends Data
{
    /**
     * @param  list<array<string, mixed>>  $sections
     */
    public function __construct(
        public ServiceHeroData $hero,
        public ?string $bodyHtml,
        public array $sections,
    ) {}
}

<?php

namespace App\Support\Enquiries;

use App\Actions\Site\BuildPageSections;
use App\Data\Home\ProcessSectionData;
use App\Support\PublicCache;

/**
 * "What happens next?": the How-we-work section on the "quote" page key,
 * shown beside the quote form, on the thanks page and after a callback
 * request. Null while it is switched off or has no steps.
 */
final class NextSteps
{
    public const string PAGE = 'quote';

    /**
     * @return array<string, mixed>|null
     */
    public static function toArray(): ?array
    {
        return PublicCache::remember('quote.next_steps', function (): ?array {
            $section = collect(app(BuildPageSections::class)(self::PAGE))
                ->first(fn (mixed $section): bool => $section instanceof ProcessSectionData);

            return $section instanceof ProcessSectionData ? $section->toArray() : null;
        });
    }
}

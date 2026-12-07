<?php

namespace App\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Machine-readable hours for the live open/closed status, worked out in the
 * browser in UK time (pages are cached, so the server can't say "open now").
 */
#[TypeScript]
class OpeningScheduleData extends Data
{
    /**
     * @param  array<string, array<int, array{opens: string, closes: string}>>  $days  weekday ("monday"…) => 24-hour periods; missing or empty = closed
     * @param  array<int, string>  $closures  Y-m-d dates the office is closed, today onwards
     */
    public function __construct(
        public array $days,
        public array $closures,
    ) {}
}

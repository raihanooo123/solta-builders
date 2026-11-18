<?php

namespace App\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A display row, e.g. days "Monday to Friday", hours "8am to 6pm".
 */
#[TypeScript]
class OpeningHoursData extends Data
{
    public function __construct(
        public string $days,
        public string $hours,
    ) {}
}

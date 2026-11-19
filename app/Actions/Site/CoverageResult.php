<?php

namespace App\Actions\Site;

use App\Enums\CoverageOutcome;
use App\Models\CoverageRule;
use App\Support\Postcodes\Postcode;
use App\Support\Postcodes\PostcodeLookupResult;

final readonly class CoverageResult
{
    public function __construct(
        public Postcode $postcode,
        public CoverageOutcome $outcome,
        public ?CoverageRule $rule,
        public PostcodeLookupResult $lookup,
    ) {}
}

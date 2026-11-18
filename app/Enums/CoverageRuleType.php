<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum CoverageRuleType: string implements HasLabel
{
    /** Outward-code letters, e.g. "LU" or "SW". */
    case PostcodeArea = 'postcode_area';

    /** Full outward code, e.g. "LU1" or "SW1A". */
    case PostcodeDistrict = 'postcode_district';

    /** Distance in miles from a centre point. */
    case Radius = 'radius';

    public function getLabel(): string
    {
        return match ($this) {
            self::PostcodeArea => 'Postcode area',
            self::PostcodeDistrict => 'Postcode district',
            self::Radius => 'Radius',
        };
    }
}

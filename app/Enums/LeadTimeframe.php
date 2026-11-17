<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum LeadTimeframe: string implements HasLabel
{
    case Asap = 'asap';
    case WithinThreeMonths = 'within_3_months';
    case ThreeToSixMonths = '3_to_6_months';
    case OverSixMonths = 'over_6_months';
    case Flexible = 'flexible';

    public function getLabel(): string
    {
        return match ($this) {
            self::Asap => 'As soon as possible',
            self::WithinThreeMonths => 'Within 3 months',
            self::ThreeToSixMonths => 'In 3–6 months',
            self::OverSixMonths => 'More than 6 months away',
            self::Flexible => 'Flexible / just researching',
        };
    }
}

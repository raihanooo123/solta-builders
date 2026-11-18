<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum BudgetBand: string implements HasLabel
{
    case Under10k = 'under_10k';
    case From10kTo25k = '10k_25k';
    case From25kTo50k = '25k_50k';
    case From50kTo100k = '50k_100k';
    case From100kTo250k = '100k_250k';
    case Over250k = 'over_250k';

    public function getLabel(): string
    {
        return match ($this) {
            self::Under10k => 'Under £10,000',
            self::From10kTo25k => '£10,000 – £25,000',
            self::From25kTo50k => '£25,000 – £50,000',
            self::From50kTo100k => '£50,000 – £100,000',
            self::From100kTo250k => '£100,000 – £250,000',
            self::Over250k => 'Over £250,000',
        };
    }
}

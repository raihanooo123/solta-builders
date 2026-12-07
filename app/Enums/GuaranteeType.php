<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum GuaranteeType: string implements HasLabel
{
    case Workmanship = 'workmanship';
    case InsuranceBacked = 'insurance_backed';
    case DepositProtection = 'deposit_protection';
    case Other = 'other';

    public function getLabel(): string
    {
        return match ($this) {
            self::Workmanship => 'Workmanship guarantee',
            self::InsuranceBacked => 'Insurance-backed guarantee',
            self::DepositProtection => 'Deposit protection',
            self::Other => 'Other protection',
        };
    }
}

<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum CustomerType: string implements HasLabel
{
    case Homeowner = 'homeowner';
    case Landlord = 'landlord';
    case Business = 'business';
    case Developer = 'developer';
    case Other = 'other';

    public function getLabel(): string
    {
        return match ($this) {
            self::Homeowner => 'Homeowner',
            self::Landlord => 'Landlord',
            self::Business => 'Business / commercial',
            self::Developer => 'Developer',
            self::Other => 'Other',
        };
    }
}

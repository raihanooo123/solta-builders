<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum AreaType: string implements HasLabel
{
    case Region = 'region';
    case County = 'county';
    case Town = 'town';

    public function getLabel(): string
    {
        return match ($this) {
            self::Region => 'Region',
            self::County => 'County',
            self::Town => 'Town',
        };
    }
}

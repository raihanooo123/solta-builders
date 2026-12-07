<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * What the visitor asked for: a quote (the full form) or a phone call back.
 */
enum LeadKind: string implements HasColor, HasLabel
{
    case Quote = 'quote';
    case Callback = 'callback';

    public function getLabel(): string
    {
        return match ($this) {
            self::Quote => 'Quote request',
            self::Callback => 'Callback',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Quote => 'gray',
            self::Callback => 'info',
        };
    }
}

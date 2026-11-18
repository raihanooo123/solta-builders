<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Days in UK week order (Monday first).
 */
enum Weekday: string implements HasLabel
{
    case Monday = 'monday';
    case Tuesday = 'tuesday';
    case Wednesday = 'wednesday';
    case Thursday = 'thursday';
    case Friday = 'friday';
    case Saturday = 'saturday';
    case Sunday = 'sunday';

    public function getLabel(): string
    {
        return __('site.days.'.$this->value);
    }

    public function schemaUrl(): string
    {
        return 'https://schema.org/'.ucfirst($this->value);
    }
}

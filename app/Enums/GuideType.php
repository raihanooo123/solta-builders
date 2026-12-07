<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum GuideType: string implements HasLabel
{
    case Cost = 'cost';
    case Planning = 'planning';

    public function getLabel(): string
    {
        return match ($this) {
            self::Cost => 'Cost guide',
            self::Planning => 'Planning guide',
        };
    }

    /** The public label (e.g. on cards and filters). */
    public function publicLabel(): string
    {
        return __('site.guides.types.'.$this->value);
    }
}

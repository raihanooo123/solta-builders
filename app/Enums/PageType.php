<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum PageType: string implements HasLabel
{
    case Legal = 'legal';
    case Content = 'content';

    public function getLabel(): string
    {
        return match ($this) {
            self::Legal => 'Legal',
            self::Content => 'Content',
        };
    }
}

<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * What a navigation item points at. Items without a link type are headings
 * (footer columns) or parents that only open a menu.
 */
enum NavigationLinkType: string implements HasLabel
{
    case Service = 'service';
    case Area = 'area';
    case Page = 'page';
    case Route = 'route';
    case Url = 'url';

    public function getLabel(): string
    {
        return match ($this) {
            self::Service => 'Service',
            self::Area => 'Area',
            self::Page => 'Page',
            self::Route => 'Site page (named route)',
            self::Url => 'Custom URL',
        };
    }
}

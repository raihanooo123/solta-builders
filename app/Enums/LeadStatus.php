<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum LeadStatus: string implements HasColor, HasLabel
{
    case New = 'new';
    case Contacted = 'contacted';
    case SiteVisitBooked = 'site_visit_booked';
    case Quoted = 'quoted';
    case Won = 'won';
    case Lost = 'lost';
    case Spam = 'spam';

    public function getLabel(): string
    {
        return match ($this) {
            self::New => 'New',
            self::Contacted => 'Contacted',
            self::SiteVisitBooked => 'Site visit booked',
            self::Quoted => 'Quoted',
            self::Won => 'Won',
            self::Lost => 'Lost',
            self::Spam => 'Spam',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::New => 'info',
            self::Contacted, self::SiteVisitBooked => 'warning',
            self::Quoted => 'primary',
            self::Won => 'success',
            self::Lost, self::Spam => 'gray',
        };
    }

    public function isOpen(): bool
    {
        return ! in_array($this, [self::Won, self::Lost, self::Spam], true);
    }

    /** Won, lost or spam: the lead's closing date is set. */
    public function isClosed(): bool
    {
        return in_array($this, [self::Won, self::Lost, self::Spam], true);
    }
}

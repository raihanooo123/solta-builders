<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Moderation state of a review. Customer submissions arrive as Pending;
 * only Published reviews are shown on the site. Rejecting always needs a
 * ReviewRejectionReason (DMCC Act 2024: negative reviews are never
 * suppressed for being negative).
 */
enum ReviewStatus: string implements HasColor, HasLabel
{
    case Pending = 'pending';
    case Published = 'published';
    case Rejected = 'rejected';

    public function getLabel(): string
    {
        return match ($this) {
            self::Pending => 'Awaiting review',
            self::Published => 'Published',
            self::Rejected => 'Not published',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Published => 'success',
            self::Rejected => 'gray',
        };
    }
}

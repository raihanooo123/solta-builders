<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Result of checking a postcode against the coverage rules.
 */
enum CoverageOutcome: string implements HasColor, HasLabel
{
    case Covered = 'covered';
    case OnRequest = 'on_request';
    case NotCovered = 'not_covered';

    public function getLabel(): string
    {
        return match ($this) {
            self::Covered => 'Covered',
            self::OnRequest => 'By arrangement',
            self::NotCovered => 'Not covered',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Covered => 'success',
            self::OnRequest => 'warning',
            self::NotCovered => 'danger',
        };
    }
}

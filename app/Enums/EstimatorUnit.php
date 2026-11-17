<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum EstimatorUnit: string implements HasLabel
{
    case SquareMetre = 'sqm';
    case LinearMetre = 'linear_m';
    case Item = 'item';
    case Room = 'room';
    case Project = 'project';

    public function getLabel(): string
    {
        return match ($this) {
            self::SquareMetre => 'per m²',
            self::LinearMetre => 'per linear metre',
            self::Item => 'per item',
            self::Room => 'per room',
            self::Project => 'per project',
        };
    }
}

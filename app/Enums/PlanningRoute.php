<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * How a project was allowed under planning rules in England.
 */
enum PlanningRoute: string implements HasLabel
{
    case PermittedDevelopment = 'permitted_development';
    case LawfulDevelopmentCertificate = 'lawful_development_certificate';
    case PriorApproval = 'prior_approval';
    case HouseholderPlanning = 'householder_planning';
    case NotNeeded = 'not_needed';

    public function getLabel(): string
    {
        return match ($this) {
            self::PermittedDevelopment => 'Permitted development',
            self::LawfulDevelopmentCertificate => 'Permitted development, with a lawful development certificate',
            self::PriorApproval => 'Prior approval (larger home extension)',
            self::HouseholderPlanning => 'Householder planning permission',
            self::NotNeeded => 'No planning permission needed',
        };
    }
}

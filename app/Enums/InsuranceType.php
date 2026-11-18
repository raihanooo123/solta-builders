<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum InsuranceType: string implements HasLabel
{
    case PublicLiability = 'public_liability';
    case EmployersLiability = 'employers_liability';
    case ContractorsAllRisk = 'contractors_all_risk';
    case ProfessionalIndemnity = 'professional_indemnity';

    public function getLabel(): string
    {
        return match ($this) {
            self::PublicLiability => 'Public liability',
            self::EmployersLiability => "Employers' liability",
            self::ContractorsAllRisk => "Contractors' all risks",
            self::ProfessionalIndemnity => 'Professional indemnity',
        };
    }
}

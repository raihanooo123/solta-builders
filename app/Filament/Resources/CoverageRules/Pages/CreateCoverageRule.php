<?php

namespace App\Filament\Resources\CoverageRules\Pages;

use App\Filament\Resources\CoverageRules\CoverageRuleResource;
use App\Filament\Resources\CoverageRules\Schemas\CoverageRuleForm;
use Filament\Resources\Pages\CreateRecord;

class CreateCoverageRule extends CreateRecord
{
    protected static string $resource = CoverageRuleResource::class;

    /**
     * Radius rules: look up the centre postcode's location.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return CoverageRuleForm::withCentre($data);
    }
}

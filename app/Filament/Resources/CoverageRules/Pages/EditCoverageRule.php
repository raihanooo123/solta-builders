<?php

namespace App\Filament\Resources\CoverageRules\Pages;

use App\Filament\Resources\CoverageRules\CoverageRuleResource;
use App\Filament\Resources\CoverageRules\Schemas\CoverageRuleForm;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCoverageRule extends EditRecord
{
    protected static string $resource = CoverageRuleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    /**
     * Radius rules: look up the centre postcode's location.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        return CoverageRuleForm::withCentre($data);
    }
}

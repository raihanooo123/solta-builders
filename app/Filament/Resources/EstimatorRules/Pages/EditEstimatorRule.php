<?php

namespace App\Filament\Resources\EstimatorRules\Pages;

use App\Filament\Resources\EstimatorRules\EstimatorRuleResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditEstimatorRule extends EditRecord
{
    protected static string $resource = EstimatorRuleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}

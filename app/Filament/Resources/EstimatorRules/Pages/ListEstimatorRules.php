<?php

namespace App\Filament\Resources\EstimatorRules\Pages;

use App\Filament\Resources\EstimatorRules\EstimatorRuleResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListEstimatorRules extends ListRecords
{
    protected static string $resource = EstimatorRuleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}

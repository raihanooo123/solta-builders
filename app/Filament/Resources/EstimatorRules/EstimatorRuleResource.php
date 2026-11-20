<?php

namespace App\Filament\Resources\EstimatorRules;

use App\Filament\Resources\EstimatorRules\Pages\CreateEstimatorRule;
use App\Filament\Resources\EstimatorRules\Pages\EditEstimatorRule;
use App\Filament\Resources\EstimatorRules\Pages\ListEstimatorRules;
use App\Filament\Resources\EstimatorRules\Schemas\EstimatorRuleForm;
use App\Filament\Resources\EstimatorRules\Tables\EstimatorRulesTable;
use App\Models\EstimatorRule;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class EstimatorRuleResource extends Resource
{
    protected static ?string $model = EstimatorRule::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalculator;

    protected static ?int $navigationSort = 4;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.business');
    }

    public static function form(Schema $schema): Schema
    {
        return EstimatorRuleForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return EstimatorRulesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEstimatorRules::route('/'),
            'create' => CreateEstimatorRule::route('/create'),
            'edit' => EditEstimatorRule::route('/{record}/edit'),
        ];
    }
}

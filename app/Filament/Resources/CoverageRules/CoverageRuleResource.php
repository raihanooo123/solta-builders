<?php

namespace App\Filament\Resources\CoverageRules;

use App\Filament\Resources\CoverageRules\Pages\CreateCoverageRule;
use App\Filament\Resources\CoverageRules\Pages\EditCoverageRule;
use App\Filament\Resources\CoverageRules\Pages\ListCoverageRules;
use App\Filament\Resources\CoverageRules\Schemas\CoverageRuleForm;
use App\Filament\Resources\CoverageRules\Tables\CoverageRulesTable;
use App\Models\CoverageRule;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class CoverageRuleResource extends Resource
{
    protected static ?string $model = CoverageRule::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGlobeEuropeAfrica;

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'label';

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.business');
    }

    public static function form(Schema $schema): Schema
    {
        return CoverageRuleForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CoverageRulesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCoverageRules::route('/'),
            'create' => CreateCoverageRule::route('/create'),
            'edit' => EditCoverageRule::route('/{record}/edit'),
        ];
    }
}

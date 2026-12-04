<?php

namespace App\Filament\Resources\CoverageRules\Tables;

use App\Enums\CoverageOutcome;
use App\Enums\CoverageRuleType;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class CoverageRulesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('priority', 'desc')
            ->columns([
                TextColumn::make('type')->badge(),
                TextColumn::make('value')->label('Postcode')->placeholder('—')
                    ->formatStateUsing(fn ($state, $record) => $record->type === CoverageRuleType::Radius ? "{$record->radius_miles} mi of {$record->centre_postcode}" : $state),
                TextColumn::make('outcome')->badge(),
                TextColumn::make('priority')->sortable(),
                TextColumn::make('label')->placeholder('—'),
                IconColumn::make('is_active')->label('Active')->boolean(),
            ])
            ->filters([
                SelectFilter::make('type')->options(CoverageRuleType::class),
                SelectFilter::make('outcome')->options(CoverageOutcome::class),
            ])
            ->recordActions([EditAction::make()]);
    }
}

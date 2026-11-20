<?php

namespace App\Filament\Resources\EstimatorRules\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class EstimatorRulesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('service.name')->label('Service')->weight('bold'),
                TextColumn::make('name'),
                TextColumn::make('rate_low')->label('Rate')->formatStateUsing(fn ($state, $record) => '£'.number_format((float) $record->rate_low).'–£'.number_format((float) $record->rate_high).' / '.$record->unit->getLabel()),
                TextColumn::make('last_reviewed_on')->label('Reviewed')->date('j M Y')
                    ->color(fn ($state) => $state !== null && $state->lt(now()->subMonths(6)) ? 'danger' : null),
                IconColumn::make('is_active')->label('Active')->boolean(),
            ])
            ->recordActions([EditAction::make()]);
    }
}

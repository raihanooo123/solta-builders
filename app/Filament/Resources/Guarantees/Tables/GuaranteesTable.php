<?php

namespace App\Filament\Resources\Guarantees\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class GuaranteesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('name')->weight('bold'),
                TextColumn::make('type')->badge(),
                TextColumn::make('provider')->placeholder('—'),
                TextColumn::make('expires_at')->label('Offer ends')->date('j M Y')->placeholder('—')
                    ->color(fn ($state) => $state !== null && $state->isPast() ? 'danger' : null),
                IconColumn::make('is_published')->label('Published')->boolean(),
            ])
            ->recordActions([EditAction::make()]);
    }
}

<?php

namespace App\Filament\Resources\InsurancePolicies\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class InsurancePoliciesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('expires_at')
            ->columns([
                TextColumn::make('type')->badge(),
                TextColumn::make('insurer')->weight('bold'),
                TextColumn::make('cover_amount')->label('Cover')->money('GBP', decimalPlaces: 0),
                TextColumn::make('expires_at')->label('Expires')->date('j M Y')
                    ->color(fn ($state) => $state !== null && $state->isPast() ? 'danger' : null),
                IconColumn::make('show_on_site')->label('On site')->boolean(),
                IconColumn::make('certificate_public')->label('Certificate public')->boolean(),
            ])
            ->recordActions([EditAction::make()]);
    }
}

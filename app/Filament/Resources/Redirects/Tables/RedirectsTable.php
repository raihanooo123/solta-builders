<?php

namespace App\Filament\Resources\Redirects\Tables;

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class RedirectsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('updated_at', 'desc')
            ->columns([
                TextColumn::make('from_path')->label('Old address')->searchable(),
                TextColumn::make('to_path')->label('New address')->placeholder('Gone')->searchable(),
                TextColumn::make('status_code')->label('Type')->badge(),
                TextColumn::make('hits')->sortable(),
                TextColumn::make('last_hit_at')->label('Last used')->since()->placeholder('Never'),
                IconColumn::make('is_active')->label('Active')->boolean(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }
}

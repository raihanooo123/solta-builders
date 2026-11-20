<?php

namespace App\Filament\Resources\Areas\Tables;

use App\Enums\AreaType;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class AreasTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->searchable()->sortable()->weight('bold'),
                TextColumn::make('type')->badge(),
                TextColumn::make('parent.name')->label('Within')->placeholder('—'),
                IconColumn::make('show_page')->label('Own page')->boolean(),
                TextColumn::make('updated_at')->label('Updated')->since()->sortable(),
            ])
            ->filters([
                SelectFilter::make('type')->options(AreaType::class),
                TernaryFilter::make('show_page')->label('Own page'),
            ])
            ->recordActions([EditAction::make()]);
    }
}

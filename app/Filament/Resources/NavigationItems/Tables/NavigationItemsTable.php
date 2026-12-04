<?php

namespace App\Filament\Resources\NavigationItems\Tables;

use App\Enums\NavigationLocation;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class NavigationItemsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->defaultGroup('location')
            ->columns([
                TextColumn::make('label')->placeholder('(linked page’s name)')->weight('bold'),
                TextColumn::make('parent.label')->label('Column')->placeholder('—'),
                TextColumn::make('link_type')->label('Links to')->badge()->placeholder('Heading'),
                IconColumn::make('is_active')->label('Shown')->boolean(),
            ])
            ->filters([SelectFilter::make('location')->options(NavigationLocation::class)])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }
}

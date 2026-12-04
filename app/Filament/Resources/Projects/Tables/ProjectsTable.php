<?php

namespace App\Filament\Resources\Projects\Tables;

use App\Enums\ProjectType;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ProjectsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('title')->searchable()->weight('bold')->wrap(),
                TextColumn::make('type')->badge(),
                TextColumn::make('service.name')->label('Service')->placeholder('—'),
                TextColumn::make('location_label')->label('Location')->placeholder('—'),
                IconColumn::make('is_published')->label('Published')->boolean(),
                IconColumn::make('is_featured')->label('Featured')->boolean(),
            ])
            ->filters([
                SelectFilter::make('type')->options(ProjectType::class),
                SelectFilter::make('service_id')->label('Service')->relationship('service', 'name'),
            ])
            ->recordActions([EditAction::make()]);
    }
}

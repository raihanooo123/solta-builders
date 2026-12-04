<?php

namespace App\Filament\Resources\PageSections\Tables;

use App\Filament\Resources\PageSections\Schemas\PageSectionForm;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;

class PageSectionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->defaultGroup(Group::make('page')->getTitleFromRecordUsing(fn ($record): string => PageSectionForm::PAGES[$record->page] ?? $record->page))
            ->columns([
                TextColumn::make('type')->badge(),
                TextColumn::make('heading')->limit(60)->placeholder('—'),
                IconColumn::make('is_enabled')->label('Shown')->boolean(),
                IconColumn::make('is_draft')->label('Draft text')->boolean()
                    ->trueIcon('heroicon-o-exclamation-triangle')->trueColor('warning')
                    ->falseIcon('heroicon-o-check')->falseColor('success'),
            ])
            ->filters([SelectFilter::make('page')->options(PageSectionForm::PAGES)])
            ->recordActions([EditAction::make()]);
    }
}

<?php

namespace App\Filament\Resources\Pages\Tables;

use App\Enums\PageType;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PagesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('title')
            ->columns([
                TextColumn::make('title')->searchable()->weight('bold'),
                TextColumn::make('type')->badge(),
                TextColumn::make('slug')->prefix('/'),
                IconColumn::make('is_published')->label('Published')->boolean(),
                TextColumn::make('last_reviewed_on')->label('Reviewed')->date('j M Y')->placeholder('—'),
                TextColumn::make('updated_at')->label('Updated')->since(),
            ])
            ->filters([SelectFilter::make('type')->options(PageType::class)])
            ->recordActions([EditAction::make()]);
    }
}

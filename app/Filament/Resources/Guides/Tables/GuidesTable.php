<?php

namespace App\Filament\Resources\Guides\Tables;

use App\Enums\GuideType;
use App\Models\Guide;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class GuidesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('title')->searchable()->weight('bold'),
                TextColumn::make('type')->badge(),
                TextColumn::make('services.name')->label('Services')->badge()->placeholder('—'),
                IconColumn::make('is_published')->label('Published')->boolean(),
                TextColumn::make('last_reviewed_on')->label('Reviewed')->date('j M Y')->placeholder('Never')
                    ->color(fn (Guide $record): ?string => $record->needsReview() ? 'danger' : null)
                    ->description(fn (Guide $record): ?string => $record->needsReview() ? 'Due for review' : null),
                TextColumn::make('updated_at')->label('Updated')->since(),
            ])
            ->filters([SelectFilter::make('type')->options(GuideType::class)])
            ->recordActions([EditAction::make()]);
    }
}

<?php

namespace App\Filament\Resources\Testimonials\Tables;

use App\Enums\TestimonialSource;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class TestimonialsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('author_name')->label('Customer')->searchable()->weight('bold'),
                TextColumn::make('rating')->formatStateUsing(fn (int $state): string => str_repeat('★', $state)),
                TextColumn::make('source')->badge(),
                TextColumn::make('reviewed_on')->label('Date')->date('j M Y'),
                IconColumn::make('is_published')->label('Published')->boolean(),
            ])
            ->filters([SelectFilter::make('source')->options(TestimonialSource::class)])
            ->recordActions([EditAction::make()]);
    }
}

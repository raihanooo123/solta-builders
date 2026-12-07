<?php

namespace App\Filament\Resources\Testimonials\Tables;

use App\Enums\ReviewStatus;
use App\Enums\TestimonialSource;
use App\Filament\Resources\Testimonials\Actions\ModerationActions;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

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
                TextColumn::make('status')->badge(),
                IconColumn::make('verified_at')->label('Verified')->boolean()
                    ->state(fn ($record): bool => $record->verified_at !== null)
                    ->tooltip('Sent through the customer’s personal review link'),
                TextColumn::make('source')->badge(),
                TextColumn::make('reviewed_on')->label('Date')->date('j M Y'),
            ])
            ->filters([
                SelectFilter::make('source')->options(TestimonialSource::class),
                SelectFilter::make('status')->options(ReviewStatus::class),
                TernaryFilter::make('verified')
                    ->label('Verified customer')
                    ->queries(
                        true: fn (Builder $query) => $query->whereNotNull('verified_at'),
                        false: fn (Builder $query) => $query->whereNull('verified_at'),
                    ),
            ])
            ->recordActions([
                ModerationActions::approve(),
                ModerationActions::reject(),
                EditAction::make(),
            ]);
    }
}

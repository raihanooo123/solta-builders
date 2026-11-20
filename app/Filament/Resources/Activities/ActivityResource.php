<?php

namespace App\Filament\Resources\Activities;

use App\Filament\Resources\Activities\Pages\ListActivities;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Activity;

/**
 * Who changed what, and when (owners only, read-only). Field names only,
 * never values. Entries about a lead go when it is anonymised or deleted.
 */
class ActivityResource extends Resource
{
    protected static ?string $model = Activity::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static ?string $navigationLabel = 'Activity log';

    protected static ?string $modelLabel = 'activity';

    protected static ?int $navigationSort = 10;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.settings');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('When')->dateTime('j M Y, H:i')->sortable(),
                TextColumn::make('causer.name')->label('Who')->placeholder('System'),
                TextColumn::make('description')->label('What')->badge(),
                TextColumn::make('subject_type')->label('Record')
                    ->formatStateUsing(fn (?string $state, Activity $record): string => $state ? str($state)->headline().' #'.$record->subject_id : '—'),
                TextColumn::make('properties')->label('Details')
                    ->state(fn (Activity $record): string => self::details($record))
                    ->wrap(),
            ])
            ->filters([
                SelectFilter::make('subject_type')->label('Record type')
                    ->options(fn (): array => Activity::query()->whereNotNull('subject_type')->distinct()->pluck('subject_type', 'subject_type')
                        ->map(fn (string $type): string => (string) str($type)->headline())->all()),
                SelectFilter::make('causer_id')->label('Who')
                    ->options(fn (): array => User::query()->orderBy('name')->pluck('name', 'id')->all()),
            ]);
    }

    private static function details(Activity $activity): string
    {
        $properties = $activity->properties?->toArray() ?? [];

        if (isset($properties['fields']) && is_array($properties['fields'])) {
            return 'Changed: '.implode(', ', $properties['fields']);
        }

        return collect($properties)
            ->map(fn (mixed $value, string $key): string => $key.': '.(is_scalar($value) ? (string) $value : json_encode($value)))
            ->implode(' · ');
    }

    public static function getPages(): array
    {
        return ['index' => ListActivities::route('/')];
    }
}

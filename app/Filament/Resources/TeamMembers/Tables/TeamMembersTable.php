<?php

namespace App\Filament\Resources\TeamMembers\Tables;

use App\Models\TeamMember;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TeamMembersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->columns([
                SpatieMediaLibraryImageColumn::make('photo')->collection(TeamMember::PHOTO)->conversion('w320')->circular()->label(''),
                TextColumn::make('name')->weight('bold')->searchable(),
                TextColumn::make('role'),
                TextColumn::make('services.name')->badge()->placeholder('—'),
                IconColumn::make('publish_consent_at')->label('Consent')->boolean()->getStateUsing(fn (TeamMember $record): bool => $record->publish_consent_at !== null),
                IconColumn::make('is_published')->label('Published')->boolean(),
            ])
            ->recordActions([EditAction::make()]);
    }
}

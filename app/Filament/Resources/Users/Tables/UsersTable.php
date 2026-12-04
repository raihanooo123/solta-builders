<?php

namespace App\Filament\Resources\Users\Tables;

use App\Models\User;
use App\Support\Admin\ActivityLog;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->weight('bold'),
                TextColumn::make('email'),
                TextColumn::make('role')->badge(),
                IconColumn::make('two_factor')->label('Two-factor')->boolean()
                    ->state(fn (User $record): bool => $record->hasTwoFactorEnabled()),
                IconColumn::make('is_admin')->label('Admin flag')->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
                // Lost phone: the user sets two-factor up again at next sign-in.
                Action::make('resetTwoFactor')
                    ->label('Reset two-factor')
                    ->icon('heroicon-o-key')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->visible(fn (User $record): bool => $record->hasTwoFactorEnabled())
                    ->action(function (User $record): void {
                        $record->forceFill(['app_authentication_secret' => null, 'app_authentication_recovery_codes' => null])->save();
                        ActivityLog::record('two-factor reset', $record);
                    }),
            ]);
    }
}

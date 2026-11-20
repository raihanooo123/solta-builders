<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Enums\UserRole;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

/**
 * Admin users (owners only). Everyone must set up two-factor sign-in when
 * they first sign in.
 */
class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('name')->required()->maxLength(120),
            TextInput::make('email')->email()->required()->maxLength(255)->unique(ignoreRecord: true),
            Select::make('role')->options(UserRole::class)->required()->default(UserRole::Editor)
                ->helperText('Editors manage content, projects, media and menus; owners also see leads, settings, exports and users.'),
            Toggle::make('is_admin')->label('Can sign in to the admin')
                ->helperText('Also allowed: anyone with an email at an allowed company domain (ADMIN_EMAIL_DOMAINS).'),
            TextInput::make('password')->password()->revealable()
                ->required(fn (string $operation): bool => $operation === 'create')
                ->dehydrated(fn (?string $state): bool => filled($state))
                ->rule('min:12')
                ->helperText('At least 12 characters. Leave empty to keep the current password.'),
        ]);
    }
}

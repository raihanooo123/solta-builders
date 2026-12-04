<?php

namespace App\Filament\Resources\Accreditations\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

/**
 * Only memberships actually held. Hidden on the site after the expiry date.
 */
class AccreditationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('name')->required()->maxLength(120),
            TextInput::make('membership_number')->maxLength(60),
            TextInput::make('verification_url')->label('Verification link')->url()->maxLength(500)
                ->helperText('Where a visitor can check the membership.'),
            DatePicker::make('issued_on'),
            DatePicker::make('expires_at')->label('Expires')->helperText('Hidden on the site after this date.'),
            Textarea::make('description')->rows(2)->columnSpanFull(),
            SpatieMediaLibraryFileUpload::make('logo')->collection('logo')->image()->maxSize(5 * 1024),
            Toggle::make('is_published')->label('Published'),
        ]);
    }
}

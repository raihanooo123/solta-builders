<?php

namespace App\Filament\Resources\InsurancePolicies\Schemas;

use App\Enums\InsuranceType;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class InsurancePolicyForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Select::make('type')->options(InsuranceType::class)->required(),
            TextInput::make('insurer')->required()->maxLength(120),
            TextInput::make('policy_number')->maxLength(60),
            TextInput::make('cover_amount')->label('Cover (£)')->numeric()->prefix('£'),
            DatePicker::make('starts_at')->label('Starts'),
            DatePicker::make('expires_at')->label('Expires')->required()->helperText('Hidden on the site after this date.'),
            Textarea::make('notes')->rows(2)->columnSpanFull(),
            SpatieMediaLibraryFileUpload::make('certificate')->collection('certificate')
                ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png'])->maxSize(10 * 1024),
            Toggle::make('show_on_site')->label('Show on the site'),
        ]);
    }
}

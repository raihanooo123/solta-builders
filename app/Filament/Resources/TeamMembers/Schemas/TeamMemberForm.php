<?php

namespace App\Filament\Resources\TeamMembers\Schemas;

use App\Models\TeamMember;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

/**
 * Real people only, each with their agreement to appear. Without a photo the
 * site shows their initials: never use a stock photo.
 */
class TeamMemberForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('name')->required()->maxLength(80),
            TextInput::make('role')->required()->maxLength(80)->helperText('e.g. “Site manager”.'),
            Textarea::make('bio')->label('About them')->rows(3)->maxLength(600)->columnSpanFull(),
            TextInput::make('years_experience')->label('Years in the trade')->numeric()->minValue(0)->maxValue(70),
            TagsInput::make('qualifications')->helperText('Only qualifications they hold, e.g. “CSCS Gold card”.')
                ->splitKeys(['Enter', ','])->nestedRecursiveRules(['max:80']),
            Select::make('services')->label('Leads this work')->relationship('services', 'name')->multiple()->preload()->columnSpanFull()
                ->helperText('They appear in “Your project team” on these service pages.'),
            SpatieMediaLibraryFileUpload::make('photo')->collection(TeamMember::PHOTO)->image()->imageEditor()
                ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->maxSize(10 * 1024)->columnSpanFull()
                ->helperText('A real photo of this person. Without one, their initials are shown.'),

            Section::make('Consent and visibility')->columns(2)->columnSpanFull()->components([
                DateTimePicker::make('publish_consent_at')->label('Agreed to appear on the site')->seconds(false)->live()
                    ->helperText('When they agreed to their name, photo and details being published. Clear it if they withdraw.'),
                Toggle::make('is_published')->label('Published')
                    ->disabled(fn (Get $get): bool => blank($get('publish_consent_at')))
                    ->helperText(fn (Get $get): ?string => blank($get('publish_consent_at')) ? 'Record their consent first.' : null),
            ]),
        ]);
    }
}

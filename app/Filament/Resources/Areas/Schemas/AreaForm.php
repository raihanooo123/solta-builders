<?php

namespace App\Filament\Resources\Areas\Schemas;

use App\Enums\AreaType;
use App\Filament\Schemas\SeoFields;
use App\Models\Area;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class AreaForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Area')->columns(2)->columnSpanFull()->components([
                TextInput::make('name')->required()->maxLength(120),
                Select::make('type')->options(AreaType::class)->required()->native(false),
                Select::make('parent_id')->label('Within')->relationship('parent', 'name')->searchable()->preload()
                    ->helperText('Town → county → region.'),
                TextInput::make('slug')->maxLength(120)->unique(ignoreRecord: true)
                    ->helperText('Leave empty to create from the name. Changing it adds a redirect.'),
                TextInput::make('headline')->maxLength(160)->columnSpanFull(),
                Textarea::make('intro')->rows(3)->maxLength(600)->columnSpanFull(),
                MarkdownEditor::make('body')->fileAttachments(false)->label('Main text')->columnSpanFull()
                    ->helperText('Genuinely local content: at least 150 words, and no more than 60% similar to any other area page (the launch check measures this).'),
                TextInput::make('map_postcode')->label('Map postcode')->maxLength(10)
                    ->helperText('A postcode or district (e.g. LU1) near the middle of the area. Its position on the coverage map is looked up when you save.'),
                Placeholder::make('map_position')->label('Map position')
                    ->content(fn (?Area $record): string => $record?->latitude !== null && $record->longitude !== null
                        ? "{$record->latitude}, {$record->longitude}"
                        : 'Not found yet: check the map postcode, then save again.'),
            ]),
            Section::make('Page')->columns(2)->columnSpanFull()->components([
                Toggle::make('show_page')->label('Has its own page')
                    ->helperText('Only switch on with real local content (no thin doorway pages).'),
                TextInput::make('sort_order')->numeric()->default(0),
            ]),
            SeoFields::section()->columnSpanFull(),
        ]);
    }
}

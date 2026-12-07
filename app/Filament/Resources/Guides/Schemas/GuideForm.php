<?php

namespace App\Filament\Resources\Guides\Schemas;

use App\Enums\GuideType;
use App\Filament\Schemas\SeoFields;
use App\Models\Guide;
use App\Models\TeamMember;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

/**
 * Cost and planning guides. Cost guides show live estimator rates for their
 * services; planning guides show the planning disclaimer from Site settings.
 */
class GuideForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Guide')->columns(2)->columnSpanFull()->components([
                TextInput::make('title')->required()->maxLength(160),
                Select::make('type')->options(GuideType::class)->required()->native(false)
                    ->helperText('Cost guides show today’s estimator rates for their services. Planning guides show the planning disclaimer (Site settings → Guides).'),
                TextInput::make('slug')->maxLength(120)->unique(ignoreRecord: true)
                    ->helperText('The address (/guides/…). Changing it adds a redirect from the old one.'),
                DatePicker::make('last_reviewed_on')->label('Last reviewed')
                    ->helperText('Shown on the guide. The launch check warns after '.Guide::REVIEW_MONTHS.' months.'),
                Textarea::make('summary')->rows(2)->maxLength(300)->columnSpanFull()
                    ->helperText('Shown under the title and on guide cards.'),
                MarkdownEditor::make('body')->fileAttachments(false)->label('Text')->columnSpanFull()
                    ->helperText('Markdown. "#" headings become H2; three or more give the guide a contents list.'),
            ]),
            Section::make('Links')->columns(2)->columnSpanFull()->components([
                Select::make('services')->relationship('services', 'name')->multiple()->preload()
                    ->helperText('The guide is listed on these service pages; cost guides show their rates.'),
                Select::make('areas')->relationship('areas', 'name')->multiple()->searchable()->preload()
                    ->helperText('Optional. Listed on these area pages.'),
                Select::make('author_id')->label('Written by')
                    ->relationship('author', 'name', fn (Builder $query) => $query->orderBy('name'))
                    ->getOptionLabelFromRecordUsing(fn (TeamMember $record): string => $record->name.' ('.$record->role.')')
                    ->helperText('Optional. Shown only while the team member is published with consent.'),
            ]),
            Section::make('Visibility')->columns(2)->columnSpanFull()->components([
                Toggle::make('is_published')->label('Published'),
                TextInput::make('sort_order')->numeric()->default(0),
            ]),
            SeoFields::section()->columnSpanFull(),
        ]);
    }
}

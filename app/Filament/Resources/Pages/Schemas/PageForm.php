<?php

namespace App\Filament\Resources\Pages\Schemas;

use App\Enums\PageType;
use App\Filament\Schemas\SeoFields;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class PageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Page')->columns(2)->columnSpanFull()->components([
                TextInput::make('title')->required()->maxLength(160),
                Select::make('type')->options(PageType::class)->required()->native(false)->live(),
                TextInput::make('slug')->maxLength(120)->unique(ignoreRecord: true)
                    ->helperText('The address (/…). Changing it adds a redirect from the old one.'),
                DatePicker::make('last_reviewed_on')->label('Last reviewed')
                    ->visible(fn (Get $get): bool => $get('type') === PageType::Legal || $get('type') === PageType::Legal->value)
                    ->helperText('Shown on legal pages.'),
                Textarea::make('summary')->rows(2)->maxLength(300)->columnSpanFull(),
                MarkdownEditor::make('body')->fileAttachments(false)->label('Text')->columnSpanFull()
                    ->helperText('Markdown. "#" headings become H2; three or more give the page a table of contents. Legal wording is yours to supply and review.'),
            ]),
            Section::make('Visibility')->columns(2)->columnSpanFull()->components([
                Toggle::make('is_published')->label('Published'),
                TextInput::make('sort_order')->numeric()->default(0),
                Toggle::make('show_team')->label('Show the team below the text')
                    ->helperText('Content pages only. The heading is set in Page sections → “Content pages with Show the team on”.')
                    ->visible(fn (Get $get): bool => in_array($get('type'), [PageType::Content, PageType::Content->value], true)),
            ]),
            SeoFields::section()->columnSpanFull(),
        ]);
    }
}

<?php

namespace App\Filament\Resources\Services\Schemas;

use App\Filament\Schemas\SeoFields;
use App\Filament\Schemas\VideoFields;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ServiceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Service')->columns(2)->columnSpanFull()->components([
                TextInput::make('name')->required()->maxLength(120),
                Select::make('service_category_id')->label('Category')->relationship('category', 'name')->required()->preload(),
                TextInput::make('slug')->maxLength(120)->unique(ignoreRecord: true)
                    ->helperText('The web address (/services/…). Leave empty to create from the name. Changing it adds a redirect from the old address.'),
                TextInput::make('menu_label')->maxLength(60)->helperText('Shorter name for menus (optional).'),
                TextInput::make('headline')->maxLength(160)->columnSpanFull()->helperText('Page H1; defaults to the name.'),
                Textarea::make('summary')->required()->rows(2)->maxLength(300)->columnSpanFull()->helperText('One or two sentences for cards and menus.'),
                Textarea::make('intro')->rows(3)->maxLength(600)->columnSpanFull()
                    ->helperText('Shown under the heading and used as the meta description. Required before launch.'),
                MarkdownEditor::make('body')->fileAttachments(false)->label('Main text')->columnSpanFull()
                    ->helperText('Markdown. "#" headings become H2. Required before launch.'),
                TagsInput::make('included')->label('What’s included')->columnSpanFull()->splitKeys(['Enter']),
                TextInput::make('inspiration_heading')->label('“Ideas & inspiration” heading')->maxLength(120)->columnSpanFull()
                    ->helperText('E.g. "Ideas for your extension". Leave empty to use the template heading. Add the photos under Images → Ideas & inspiration.'),
            ]),
            VideoFields::section(mayBeOthersWork: true),
            Section::make('Visibility')->columns(4)->columnSpanFull()->components([
                Toggle::make('is_published')->label('Published'),
                Toggle::make('show_in_menu')->label('In menus')->default(true),
                Toggle::make('is_featured')->label('Featured on home'),
                TextInput::make('sort_order')->numeric()->default(0),
            ]),
            SeoFields::section()->columnSpanFull(),
        ]);
    }
}

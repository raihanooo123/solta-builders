<?php

namespace App\Filament\Resources\PageSections\Schemas;

use App\Enums\PageSectionType;
use App\Models\PageSection;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

/**
 * Editable page sections. Seeded draft text stays flagged (and blocks
 * launch) until it is replaced.
 */
class PageSectionForm
{
    /** Pages built from sections, with the placeholders their headings may use. */
    public const array PAGES = [
        'home' => 'Home',
        'services' => 'Services index',
        'areas' => 'Areas index',
        'contact' => 'Contact',
        'quote' => 'Quote form (“What happens next?”, also shown after a callback request)',
        'projects' => 'Projects',
        'reviews' => 'Reviews',
        'protection' => 'Your protection',
        'guides' => 'Guides',
        'service-template' => 'Service page template (:service, :category)',
        'area-template' => 'Area page template (:area, :parent)',
        'project-template' => 'Project pages (timeline heading, “Planning a similar project?”)',
        'content-template' => 'Content pages with “Show the team” on (About)',
    ];

    public static function configure(Schema $schema): Schema
    {
        $is = fn (PageSectionType ...$types): \Closure => fn (Get $get): bool => in_array(
            $get('type') instanceof PageSectionType ? $get('type') : PageSectionType::tryFrom((string) $get('type')),
            $types,
            true,
        );

        return $schema->components([
            Section::make('Section')->columns(2)->columnSpanFull()->components([
                Select::make('page')->options(self::PAGES)->required()->disabledOn('edit'),
                Select::make('type')->options(PageSectionType::class)->required()->live()->disabledOn('edit'),
                Placeholder::make('draft')
                    ->label('Draft text')
                    ->content(fn (?PageSection $record): string => $record?->is_draft
                        ? 'Still has seeded draft text in: '.implode(', ', $record->draftFields()).'. Replace it before launch.'
                        : 'No draft text.')
                    ->visibleOn('edit')
                    ->columnSpanFull(),
                Toggle::make('is_enabled')->label('Shown on the page')->default(true),
                TextInput::make('cta_label')->label('Button label')->maxLength(60)
                    ->visible($is(PageSectionType::Hero, PageSectionType::CtaBand)),
            ]),
            Section::make('Text')->columns(2)->columnSpanFull()->components([
                TextInput::make('eyebrow')->maxLength(80),
                TextInput::make('heading')->maxLength(160),
                Textarea::make('intro')->rows(3)->maxLength(600)->columnSpanFull(),
                Repeater::make('items')
                    ->label(fn (Get $get): string => $is(PageSectionType::Commitments)($get) ? 'Commitments' : 'Steps')
                    ->schema([
                        TextInput::make('title')->required()->maxLength(80),
                        Textarea::make('body')->rows(2)->maxLength(300),
                    ])
                    ->reorderable()
                    ->visible($is(PageSectionType::Process, PageSectionType::Commitments))
                    ->columnSpanFull(),
            ]),
            Section::make('Options')->columns(2)->columnSpanFull()
                ->visible($is(PageSectionType::Hero, PageSectionType::Projects, PageSectionType::Testimonials, PageSectionType::RelatedServices))
                ->components([
                    Select::make('options.tone')->label('Colour')->options(['emerald' => 'Emerald', 'paper' => 'Paper'])
                        ->visible($is(PageSectionType::Hero)),
                    Toggle::make('options.show_phone')->label('Show phone button')->visible($is(PageSectionType::Hero)),
                    Toggle::make('options.show_postcode_teaser')->label('Show postcode checker')->visible($is(PageSectionType::Hero)),
                    TextInput::make('options.teaser_heading')->label('Postcode checker heading')->maxLength(80)
                        ->visible($is(PageSectionType::Hero)),
                    TextInput::make('options.limit')->label('How many to show')->numeric()->minValue(1)->maxValue(12)
                        ->visible($is(PageSectionType::Projects, PageSectionType::Testimonials, PageSectionType::RelatedServices)),
                ]),
        ]);
    }
}

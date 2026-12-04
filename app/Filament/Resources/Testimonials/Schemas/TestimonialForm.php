<?php

namespace App\Filament\Resources\Testimonials\Schemas;

use App\Enums\TestimonialSource;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

/**
 * Reviews must be genuine (DMCC Act 2024): real customers, not edited to
 * change meaning, with where they were published.
 */
class TestimonialForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Review')->columns(2)->columnSpanFull()->components([
                TextInput::make('author_name')->label('Customer name (as published)')->required()->maxLength(80),
                TextInput::make('author_location')->label('Location')->maxLength(80),
                Select::make('rating')->options([5 => '5 stars', 4 => '4 stars', 3 => '3 stars', 2 => '2 stars', 1 => '1 star'])->required(),
                DatePicker::make('reviewed_on')->label('Review date')->required(),
                Textarea::make('body')->label('Review text')->required()->rows(4)->columnSpanFull()
                    ->helperText('Exactly as written. You may shorten it, but never change its meaning.'),
                Select::make('source')->options(TestimonialSource::class)->required()->live(),
                TextInput::make('source_url')->label('Link to the review')->url()->maxLength(500)
                    ->required(fn (Get $get): bool => ! in_array($get('source'), [TestimonialSource::Direct, TestimonialSource::Direct->value], true)),
                Select::make('service_id')->label('Service')->relationship('service', 'name'),
                Select::make('area_id')->label('Area')->relationship('area', 'name')->searchable()->preload(),
                Select::make('project_id')->label('Project')->relationship('project', 'title')->searchable()->preload(),
            ]),
            Section::make('Visibility')->columns(3)->columnSpanFull()->components([
                Toggle::make('is_published')->label('Published'),
                Toggle::make('is_featured')->label('Featured'),
                TextInput::make('sort_order')->numeric()->default(0),
                Checkbox::make('genuine')
                    ->label('I confirm this is a genuine review from a real customer, not written, paid for or incentivised by us.')
                    ->accepted()
                    ->dehydrated(false)
                    ->columnSpanFull(),
            ]),
        ]);
    }
}

<?php

namespace App\Filament\Resources\Projects\Schemas;

use App\Enums\BudgetBand;
use App\Enums\ProjectType;
use App\Filament\Schemas\SeoFields;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

/**
 * Projects. "Completed" is only for Solta Builders' own finished work; the
 * other types are always shown with their badge and disclosure.
 */
class ProjectForm
{
    public static function configure(Schema $schema): Schema
    {
        $type = fn (Get $get): ?ProjectType => $get('type') instanceof ProjectType ? $get('type') : ProjectType::tryFrom((string) $get('type'));

        return $schema->components([
            Section::make('Project')->columns(2)->columnSpanFull()->components([
                Select::make('type')->options(ProjectType::class)->required()->live()->native(false)
                    ->helperText('Completed = Solta Builders’ own finished job. Use the other types for earlier team work and examples.'),
                Placeholder::make('disclosure')->label('Shown on the site with this type')
                    ->content(fn (Get $get): string => $type($get)?->publicDisclosure() ?? 'No label (our own completed work).'),
                TextInput::make('title')->required()->maxLength(160),
                TextInput::make('slug')->maxLength(160)->unique(ignoreRecord: true)->helperText('Leave empty to create from the title.'),
                Select::make('service_id')->label('Service')->relationship('service', 'name')->preload(),
                Select::make('area_id')->label('Area')->relationship('area', 'name')->searchable()->preload()
                    ->hidden(fn (Get $get): bool => $type($get) === ProjectType::Example),
                TextInput::make('location_label')->label('Location shown')->maxLength(120)
                    ->helperText('E.g. "Harpenden, Hertfordshire". Not used for examples.')
                    ->hidden(fn (Get $get): bool => $type($get) === ProjectType::Example),
                DatePicker::make('completed_on')->label('Completed')
                    ->required(fn (Get $get): bool => $type($get) === ProjectType::Completed)
                    ->hidden(fn (Get $get): bool => $type($get) === ProjectType::Example),
                Select::make('budget_band')->options(BudgetBand::class),
                Toggle::make('show_budget')->label('Show the budget on the site')->default(true),
                TextInput::make('duration_weeks')->label('Duration (weeks)')->numeric()->minValue(1),
            ]),
            Section::make('Story')->columnSpanFull()->components([
                Textarea::make('summary')->required()->rows(2)->maxLength(300),
                Textarea::make('brief')->rows(3),
                Textarea::make('challenge')->rows(3),
                Textarea::make('solution')->rows(3),
                Textarea::make('outcome')->rows(3),
            ]),
            Section::make('Visibility')->columns(3)->columnSpanFull()->components([
                Toggle::make('is_published')->label('Published'),
                Toggle::make('is_featured')->label('Featured'),
                TextInput::make('sort_order')->numeric()->default(0),
            ]),
            SeoFields::section()->columnSpanFull(),
        ]);
    }
}

<?php

namespace App\Filament\Resources\Projects\Schemas;

use App\Enums\BudgetBand;
use App\Enums\PlanningRoute;
use App\Enums\ProjectType;
use App\Filament\Schemas\SeoFields;
use App\Filament\Schemas\VideoFields;
use App\Models\Project;
use App\Models\ProjectTimelineStep;
use App\Models\Testimonial;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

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
                TextInput::make('property_type')->label('Property')->maxLength(80)->helperText('E.g. “1930s semi-detached house”.'),
                TextInput::make('floor_area_m2')->label('Floor area added (m²)')->numeric()->minValue(1)->maxValue(5000),
                Select::make('planning_route')->label('Planning')->options(PlanningRoute::class)->placeholder('Not shown'),
            ]),
            Section::make('More key facts')->columnSpanFull()->collapsible()
                ->description('Up to six more facts for the panel, e.g. “Steel beams” → “3”. Leave out anything you cannot stand behind.')
                ->components([
                    Repeater::make('extra_facts')->hiddenLabel()->maxItems(6)->reorderable()->columns(2)->defaultItems(0)
                        ->schema([
                            TextInput::make('label')->required()->maxLength(40),
                            TextInput::make('value')->required()->maxLength(80),
                        ]),
                ]),
            Section::make('Story')->columnSpanFull()->components([
                Textarea::make('summary')->required()->rows(2)->maxLength(300),
                Textarea::make('brief')->label('The client’s brief')->rows(3)
                    ->helperText('What the client asked for, in a sentence or two. Shown at the top of the case study.'),
                Textarea::make('challenge')->rows(3),
                Textarea::make('solution')->rows(3),
                Textarea::make('outcome')->rows(3),
            ]),
            Section::make('Build timeline')->columnSpanFull()->collapsible()
                ->description('The stages of the build in order, each with an optional photo. Only photos of this project.')
                ->components([
                    Repeater::make('timelineSteps')->relationship()->orderColumn('sort_order')->hiddenLabel()
                        ->addActionLabel('Add a stage')->defaultItems(0)->columns(2)->collapsible()
                        ->itemLabel(fn (array $state): ?string => trim(($state['stage_label'] ?? '').' '.($state['title'] ?? '')) ?: null)
                        ->schema([
                            TextInput::make('stage_label')->label('When')->maxLength(60)->helperText('E.g. “Weeks 1–2”.'),
                            TextInput::make('title')->required()->maxLength(120),
                            Textarea::make('body')->label('What happened')->rows(2)->maxLength(600)->columnSpanFull(),
                            SpatieMediaLibraryFileUpload::make('photo')->collection(ProjectTimelineStep::PHOTO)->image()
                                ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->maxSize(10 * 1024)->live(),
                            TextInput::make('photo_alt')->label('Photo description (alt text)')->maxLength(200)
                                ->required(fn (Get $get): bool => filled($get('photo')))
                                ->helperText('Required with a photo: describe what it shows.'),
                        ]),
                ]),
            Section::make('Client review')->columnSpanFull()
                ->hidden(fn (Get $get): bool => $type($get) === ProjectType::Example)
                ->components([
                    Select::make('featured_testimonial_id')->label('Featured review')
                        ->options(fn (?Project $record): array => $record === null ? [] : Testimonial::query()->published()
                            ->where('project_id', $record->id)->orderByDesc('reviewed_on')->get()
                            ->mapWithKeys(fn (Testimonial $testimonial): array => [$testimonial->id => $testimonial->author_name.' – '.Str::limit($testimonial->body, 60)])
                            ->all())
                        ->placeholder('The newest review linked to this project')
                        ->helperText('Published reviews linked to this project (link them from the review). Examples never show reviews.'),
                ]),
            VideoFields::section(),
            Section::make('Visibility')->columns(3)->columnSpanFull()->components([
                Toggle::make('is_published')->label('Published'),
                Toggle::make('is_featured')->label('Featured'),
                TextInput::make('sort_order')->numeric()->default(0),
            ]),
            SeoFields::section()->columnSpanFull(),
        ]);
    }
}

<?php

namespace App\Filament\Resources\Projects\RelationManagers;

use App\Models\Project;
use App\Models\ProjectComparison;
use App\Support\Admin\ActivityLog;
use App\Support\OwnershipWording;
use Closure;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Before/after pairs for the slider (build step 12). Both images need alt
 * text and a source; the same ownership rules apply as for other images.
 */
class ComparisonsRelationManager extends RelationManager
{
    protected static string $relationship = 'comparisons';

    protected static ?string $title = 'Before and after';

    public function form(Schema $schema): Schema
    {
        $ownership = fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get): void {
            if (! $get('is_own_work') && OwnershipWording::claimsOwnership(is_string($value) ? $value : null)) {
                $fail(__('admin.images.ownership_error'));
            }
        };
        $properties = fn (string $which): Closure => fn (Get $get): array => [
            'alt' => (string) $get("{$which}_alt"),
            'source' => (string) $get('source'),
            'is_own_work' => (bool) $get('is_own_work'),
        ];

        return $schema->columns(2)->components([
            TextInput::make('caption')->maxLength(200)->columnSpanFull()->rules([$ownership]),
            SpatieMediaLibraryFileUpload::make('before')->collection('before')->image()->maxSize(15 * 1024)->required()
                ->customProperties($properties('before')),
            SpatieMediaLibraryFileUpload::make('after')->collection('after')->image()->maxSize(15 * 1024)->required()
                ->customProperties($properties('after')),
            TextInput::make('before_alt')->label('Before: alt text')->required()->maxLength(200)->rules([$ownership])
                ->afterStateHydrated(fn (TextInput $component, $record) => $component->state($record?->getFirstMedia('before')?->getCustomProperty('alt'))),
            TextInput::make('after_alt')->label('After: alt text')->required()->maxLength(200)->rules([$ownership])
                ->afterStateHydrated(fn (TextInput $component, $record) => $component->state($record?->getFirstMedia('after')?->getCustomProperty('alt'))),
            TextInput::make('source')->label(__('admin.images.source'))->helperText(__('admin.images.source_help'))->required()->columnSpanFull()
                ->afterStateHydrated(fn (TextInput $component, $record) => $component->state($record?->getFirstMedia('before')?->getCustomProperty('source'))),
            Toggle::make('is_own_work')->label(__('admin.images.own_work'))->live()
                ->afterStateHydrated(fn (Toggle $component, $record) => $component->state((bool) $record?->getFirstMedia('before')?->getCustomProperty('is_own_work'))),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->columns([
                SpatieMediaLibraryImageColumn::make('before')->collection('before')->conversion('thumb')->imageHeight(48),
                SpatieMediaLibraryImageColumn::make('after')->collection('after')->conversion('thumb')->imageHeight(48),
                TextColumn::make('caption')->limit(60)->placeholder('—'),
            ])
            ->headerActions([
                // The images are saved after this (with their alt text and source).
                CreateAction::make()->using(function (array $data): ProjectComparison {
                    $project = $this->getOwnerRecord();
                    abort_unless($project instanceof Project, 404);
                    $comparison = $project->comparisons()->create(['caption' => $data['caption'] ?? null]);
                    ActivityLog::record('before/after added', $this->getOwnerRecord(), ['comparison' => $comparison->id]);

                    return $comparison;
                }),
            ])
            ->recordActions([
                EditAction::make()->using(function (ProjectComparison $record, array $data): ProjectComparison {
                    $record->update(['caption' => $data['caption'] ?? null]);

                    // Alt text, source and own-work also apply to images already uploaded.
                    foreach (['before', 'after'] as $which) {
                        $record->getFirstMedia($which)?->setCustomProperty('alt', (string) ($data["{$which}_alt"] ?? ''))
                            ->setCustomProperty('source', (string) ($data['source'] ?? ''))
                            ->setCustomProperty('is_own_work', (bool) ($data['is_own_work'] ?? false))
                            ->save();
                    }

                    return $record;
                }),
                DeleteAction::make(),
            ]);
    }
}

<?php

namespace App\Filament\RelationManagers;

use App\Models\Area;
use App\Models\Guide;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\Project;
use App\Models\Service;
use App\Models\Testimonial;
use App\Support\Admin\ActivityLog;
use App\Support\OwnershipWording;
use App\Support\ReviewImages\ReviewImages;
use Closure;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Images on a record (hero, inspiration, cover, gallery, background), each
 * with the site's honesty rules: a source or licence is required, alt text
 * describes the image, and neither alt text nor caption may present it as
 * our work unless "our own work" is ticked. Review-only stock images are
 * flagged. Drag to reorder.
 */
class ImagesRelationManager extends RelationManager
{
    protected static string $relationship = 'media';

    /**
     * Collections each kind of record has. `alt`: descriptive alt text
     * required (false for decorative backgrounds). `single`: one image only
     * (a new upload replaces it).
     *
     * @return array<string, array{label: string, alt: bool, single: bool, caption: bool, credit: bool}>
     */
    public static function collectionsFor(Model $owner): array
    {
        $hero = ['label' => 'Hero image', 'alt' => true, 'single' => true, 'caption' => true, 'credit' => false];

        return match (true) {
            $owner instanceof Service => [
                'hero' => $hero,
                'inspiration' => ['label' => 'Ideas & inspiration', 'alt' => true, 'single' => false, 'caption' => true, 'credit' => true],
            ],
            $owner instanceof Area, $owner instanceof Page => ['hero' => $hero],
            $owner instanceof Guide => ['hero' => [...$hero, 'credit' => true]],
            $owner instanceof Project => [
                'cover' => ['label' => 'Cover', 'alt' => true, 'single' => true, 'caption' => false, 'credit' => false],
                'gallery' => ['label' => 'Gallery', 'alt' => true, 'single' => false, 'caption' => true, 'credit' => false],
            ],
            $owner instanceof Testimonial => [
                Testimonial::PHOTOS => ['label' => 'Customer photos (published)', 'alt' => true, 'single' => false, 'caption' => true, 'credit' => false],
            ],
            $owner instanceof PageSection => [
                PageSection::BACKGROUND => ['label' => 'Background (decorative)', 'alt' => false, 'single' => true, 'caption' => false, 'credit' => false],
            ],
            default => [],
        };
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        if ($ownerRecord instanceof Page && $ownerRecord->type->value === 'legal') {
            return false; // legal pages never show images
        }

        if ($ownerRecord instanceof PageSection && $ownerRecord->type->value !== 'hero') {
            return false;
        }

        return static::collectionsFor($ownerRecord) !== [] && parent::canViewForRecord($ownerRecord, $pageClass);
    }

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.images.title');
    }

    /**
     * @return array<string, array{label: string, alt: bool, single: bool, caption: bool, credit: bool}>
     */
    private function collections(): array
    {
        return static::collectionsFor($this->getOwnerRecord());
    }

    public function form(Schema $schema): Schema
    {
        $collections = $this->collections();
        $needsAlt = fn (Get $get): bool => $collections[$get('collection')]['alt'] ?? true;

        return $schema->columns(2)->components([
            Select::make('collection')
                ->label(__('admin.images.collection'))
                ->options(array_map(fn (array $config): string => $config['label'], $collections))
                ->default(array_key_first($collections))
                ->required()
                ->live()
                ->disabledOn('edit'),
            FileUpload::make('file')
                ->label(__('admin.images.file'))
                ->image()
                ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                ->maxSize(15 * 1024)
                ->disk('local')
                ->directory('admin-uploads')
                ->visibility('private')
                ->required()
                ->visibleOn('create')
                ->columnSpanFull(),
            TextInput::make('alt')
                ->label(__('admin.images.alt'))
                ->helperText(__('admin.images.alt_help'))
                ->maxLength(200)
                ->required($needsAlt)
                ->visible($needsAlt)
                ->rules([self::ownershipRule()])
                ->columnSpanFull(),
            TextInput::make('caption')
                ->label(__('admin.images.caption'))
                ->maxLength(200)
                ->visible(fn (Get $get): bool => $collections[$get('collection')]['caption'] ?? false)
                ->rules([self::ownershipRule()])
                ->columnSpanFull(),
            TextInput::make('source')
                ->label(__('admin.images.source'))
                ->helperText(__('admin.images.source_help'))
                ->required()
                ->maxLength(500)
                ->columnSpanFull(),
            TextInput::make('credit')
                ->label(__('admin.images.credit'))
                ->maxLength(200)
                ->visible(fn (Get $get): bool => $collections[$get('collection')]['credit'] ?? false),
            Toggle::make('is_own_work')
                ->label(__('admin.images.own_work'))
                ->helperText(__('admin.images.own_work_help'))
                ->live(),
        ]);
    }

    /**
     * Alt text and captions must not claim the work unless it is our own.
     */
    private static function ownershipRule(): Closure
    {
        return fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get): void {
            if (! $get('is_own_work') && OwnershipWording::claimsOwnership(is_string($value) ? $value : null)) {
                $fail(__('admin.images.ownership_error'));
            }
        };
    }

    public function table(Table $table): Table
    {
        $collections = $this->collections();

        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereIn('collection_name', array_keys($collections)))
            ->reorderable('order_column')
            ->defaultSort('order_column')
            ->columns([
                ImageColumn::make('preview')
                    ->state(fn (Media $record): string => self::previewUrl($record))
                    ->imageHeight(56),
                TextColumn::make('collection_name')->label(__('admin.images.collection'))
                    ->formatStateUsing(fn (string $state): string => $collections[$state]['label'] ?? $state)
                    ->badge(),
                TextColumn::make('custom_properties.alt')->label(__('admin.images.alt'))->limit(60)->placeholder('Decorative'),
                TextColumn::make('custom_properties.source')->label(__('admin.images.source'))->limit(40)->toggleable(),
                IconColumn::make('custom_properties.is_own_work')->label('Own work')->boolean(),
                TextColumn::make('review_only')
                    ->label('')
                    ->state(fn (Media $record): ?string => $record->getCustomProperty(ReviewImages::FLAG) === true ? (string) __('admin.images.review_only') : null)
                    ->badge()
                    ->color('danger'),
            ])
            ->filters([
                SelectFilter::make('collection_name')->label(__('admin.images.collection'))
                    ->options(array_map(fn (array $config): string => $config['label'], $collections)),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Add image')
                    ->using(function (array $data): Media {
                        /** @var HasMedia&Model $owner */
                        $owner = $this->getOwnerRecord();
                        $media = $owner->addMedia(Storage::disk('local')->path($data['file']))
                            ->withCustomProperties(self::properties($data))
                            ->toMediaCollection($data['collection']);
                        ActivityLog::record('image added', $owner, ['collection' => $data['collection'], 'media' => $media->id]);

                        return $media;
                    }),
            ])
            ->recordActions([
                EditAction::make()
                    ->fillForm(fn (Media $record): array => [
                        'collection' => $record->collection_name,
                        'alt' => $record->getCustomProperty('alt'),
                        'caption' => $record->getCustomProperty('caption'),
                        'source' => $record->getCustomProperty('source'),
                        'credit' => $record->getCustomProperty('credit') ?? $record->getCustomProperty('photographer'),
                        'is_own_work' => (bool) $record->getCustomProperty('is_own_work', false),
                    ])
                    ->using(function (Media $record, array $data): Media {
                        foreach (self::properties($data) as $key => $value) {
                            $record->setCustomProperty($key, $value);
                        }
                        $record->save();
                        ActivityLog::record('image updated', $this->getOwnerRecord(), ['media' => $record->id, 'fields' => array_keys(self::properties($data))]);

                        return $record;
                    }),
                DeleteAction::make()
                    ->after(fn (Media $record) => ActivityLog::record('image deleted', $this->getOwnerRecord(), ['media' => $record->id])),
            ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function properties(array $data): array
    {
        return array_filter([
            'alt' => isset($data['alt']) ? trim((string) $data['alt']) : null,
            'caption' => filled($data['caption'] ?? null) ? trim((string) $data['caption']) : null,
            'source' => trim((string) ($data['source'] ?? '')),
            'credit' => filled($data['credit'] ?? null) ? trim((string) $data['credit']) : null,
            'is_own_work' => (bool) ($data['is_own_work'] ?? false),
        ], fn (mixed $value): bool => $value !== null);
    }

    private static function previewUrl(Media $media): string
    {
        foreach (['thumb', 'w480', 'w640'] as $conversion) {
            if ($media->hasGeneratedConversion($conversion)) {
                return $media->getUrl($conversion);
            }
        }

        return $media->getUrl();
    }
}

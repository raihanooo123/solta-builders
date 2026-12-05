<?php

namespace App\Filament\Resources\Projects\Pages;

use App\Filament\Resources\Projects\ProjectResource;
use App\Models\Project;
use App\Models\ProjectReveal;
use App\Support\Admin\ActivityLog;
use App\Support\OwnershipWording;
use App\Support\Portfolio\RevealFrame;
use Closure;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;

/**
 * The project's X-ray Reveal, in five steps: photos → crop and align (overlay
 * slider; shift, zoom, rotate) → pins → preview → publish. The editor
 * (resources/views/filament/projects/reveal.blade.php) calls the methods
 * below; every gate is enforced on ProjectReveal, not in the browser.
 *
 * @property-read Schema $form
 */
class ManageProjectReveal extends Page
{
    use InteractsWithRecord;

    protected static string $resource = ProjectResource::class;

    protected string $view = 'filament.projects.reveal';

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public static function getNavigationLabel(): string
    {
        return __('admin.reveal.nav');
    }

    public function getTitle(): string
    {
        return __('admin.reveal.title');
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->authorizeEditing();

        $reveal = $this->reveal();
        $finished = $reveal->getFirstMedia('finished');

        $this->form->fill([
            'finished_alt' => $finished?->getCustomProperty('alt'),
            'behind_alt' => $reveal->getFirstMedia('behind')?->getCustomProperty('alt'),
            'source' => $finished?->getCustomProperty('source'),
            'is_own_work' => (bool) $finished?->getCustomProperty('is_own_work'),
        ]);
    }

    /**
     * The project's reveal, created empty on first visit (never live until published).
     */
    public function reveal(): ProjectReveal
    {
        $project = $this->project();

        return $project->reveal()->firstOrCreate([], ['is_demo' => $project->is_demo]);
    }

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

        return $schema
            ->record($this->reveal())
            ->statePath('data')
            ->columns(2)
            ->components([
                SpatieMediaLibraryFileUpload::make('finished')->label(__('admin.reveal.finished'))
                    ->helperText(__('admin.reveal.finished_help'))
                    ->collection('finished')->image()->maxSize(15 * 1024)->required()
                    ->customProperties($properties('finished')),
                SpatieMediaLibraryFileUpload::make('behind')->label(__('admin.reveal.behind'))
                    ->helperText(__('admin.reveal.behind_help'))
                    ->collection('behind')->image()->maxSize(15 * 1024)->required()
                    ->customProperties($properties('behind')),
                TextInput::make('finished_alt')->label(__('admin.reveal.finished').': '.__('admin.images.alt'))
                    ->helperText(__('admin.images.alt_help'))->required()->maxLength(200)->rules([$ownership]),
                TextInput::make('behind_alt')->label(__('admin.reveal.behind').': '.__('admin.images.alt'))
                    ->required()->maxLength(200)->rules([$ownership]),
                TextInput::make('source')->label(__('admin.images.source'))->helperText(__('admin.images.source_help'))
                    ->required()->columnSpanFull(),
                Toggle::make('is_own_work')->label(__('admin.images.own_work'))->helperText(__('admin.images.own_work_help'))->live(),
            ]);
    }

    public function savePhotos(): void
    {
        $this->authorizeEditing();
        $data = $this->form->getState();
        $reveal = $this->reveal()->refresh();

        // Alt text, source and own-work also apply to photos already uploaded.
        foreach (['finished', 'behind'] as $which) {
            $reveal->getFirstMedia($which)?->setCustomProperty('alt', (string) ($data["{$which}_alt"] ?? ''))
                ->setCustomProperty('source', (string) ($data['source'] ?? ''))
                ->setCustomProperty('is_own_work', (bool) ($data['is_own_work'] ?? false))
                ->save();
        }

        ActivityLog::record('x-ray reveal photos saved', $this->project());
        Notification::make()->success()->title(__('admin.reveal.photos_saved'))->send();
    }

    /**
     * @param  array<string, mixed>  $finished
     * @param  array<string, mixed>  $behind
     * @return array{alignmentConfirmed: bool, pinsNeedChecking: bool}
     */
    public function saveFrames(array $finished, array $behind): array
    {
        $this->authorizeEditing();
        $this->reveal()->saveFrames($finished, $behind);

        Notification::make()->success()->title(__('admin.reveal.alignment_saved'))->send();

        return $this->editorStatus();
    }

    /**
     * @return array{alignmentConfirmed: bool, pinsNeedChecking: bool}
     */
    public function confirmAlignment(): array
    {
        $this->authorizeEditing();

        try {
            $this->reveal()->confirmAlignment();
            ActivityLog::record('x-ray reveal alignment confirmed', $this->project());
            Notification::make()->success()->title(__('admin.reveal.alignment_confirmed'))->send();
        } catch (ValidationException $exception) {
            $this->fail($exception);
        }

        return $this->editorStatus();
    }

    /**
     * @param  array<int, array<string, mixed>>  $pins
     * @return array{alignmentConfirmed: bool, pinsNeedChecking: bool}
     */
    public function savePins(array $pins): array
    {
        $this->authorizeEditing();

        try {
            $this->reveal()->savePins($pins);
            Notification::make()->success()->title(__('admin.reveal.pins_saved'))->send();
        } catch (ValidationException $exception) {
            $this->fail($exception);
        }

        return $this->editorStatus();
    }

    /**
     * What the browser editor shows about the saved state.
     *
     * @return array{alignmentConfirmed: bool, pinsNeedChecking: bool}
     */
    public function editorStatus(): array
    {
        $reveal = $this->reveal();
        $alignment = $reveal->alignmentFingerprint();

        return [
            'alignmentConfirmed' => $alignment !== null && $reveal->alignment_confirmed_for === $alignment,
            'pinsNeedChecking' => $reveal->pinsNeedChecking(),
        ];
    }

    public function publish(): void
    {
        $this->authorizeEditing();

        try {
            $this->reveal()->publish();
        } catch (ValidationException $exception) {
            $this->fail($exception);

            return;
        }

        ActivityLog::record('x-ray reveal published', $this->project());
        Notification::make()->success()->title(__('admin.reveal.published'))->send();
    }

    public function unpublish(): void
    {
        $this->authorizeEditing();
        $this->reveal()->unpublish();

        ActivityLog::record('x-ray reveal unpublished', $this->project());
        Notification::make()->success()->title(__('admin.reveal.unpublished'))->send();
    }

    /**
     * Signed, short-lived preview link for the current version.
     */
    public function previewUrl(): ?string
    {
        $fingerprint = $this->reveal()->contentFingerprint();

        if ($fingerprint === null) {
            return null;
        }

        return URL::temporarySignedRoute('admin.reveal-preview', now()->addMinutes(30), [
            'project' => $this->project()->id,
            'fingerprint' => $fingerprint,
        ]).'#x-ray';
    }

    /**
     * Everything the browser editor needs. Null until both photos are processed.
     *
     * @return array<string, mixed>|null
     */
    public function editorConfig(): ?array
    {
        $reveal = $this->reveal();
        $finished = $reveal->photo('finished');
        $behind = $reveal->photo('behind');

        if ($finished === null || $behind === null) {
            return null;
        }

        return [
            'finished' => ['src' => $finished->src, 'width' => $finished->width, 'height' => $finished->height],
            'behind' => ['src' => $behind->src, 'width' => $behind->width, 'height' => $behind->height],
            'finishedFrame' => $reveal->finishedFrame()->toArray(),
            'behindFrame' => $reveal->behindFrame()->toArray(),
            'pins' => $reveal->pinList(),
            'status' => $this->editorStatus(),
            'limits' => [
                'shift' => RevealFrame::MAX_SHIFT,
                'minScale' => RevealFrame::MIN_SCALE,
                'maxScale' => RevealFrame::MAX_SCALE,
                'rotate' => RevealFrame::MAX_ROTATE,
                'pins' => ProjectReveal::MAX_PINS,
                'pinText' => ProjectReveal::PIN_TEXT_MAX,
            ],
        ];
    }

    private function project(): Project
    {
        $project = $this->getRecord();
        abort_unless($project instanceof Project, 404);

        return $project;
    }

    private function authorizeEditing(): void
    {
        abort_unless(ProjectResource::canEdit($this->project()), 403);
    }

    private function fail(ValidationException $exception): void
    {
        Notification::make()->danger()
            ->title(implode(' ', array_map(fn (mixed $message): string => implode(' ', (array) $message), $exception->errors())))
            ->send();
    }
}

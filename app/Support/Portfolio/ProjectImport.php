<?php

namespace App\Support\Portfolio;

use App\Enums\BudgetBand;
use App\Enums\PlanningRoute;
use App\Enums\ProjectType;
use App\Models\Area;
use App\Models\Project;
use App\Models\ProjectComparison;
use App\Models\ProjectTimelineStep;
use App\Models\Service;
use App\Support\Video\VideoEmbed;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Spatie\Image\Image;
use Symfony\Component\Process\ExecutableFinder;

/**
 * Imports one real project from a folder: a project.json describing it plus
 * its photos and video. The folder is the source of truth: importing again
 * updates the project (matched by slug) and replaces its images, before/after
 * pairs, timeline and video. Location and camera data are removed from every
 * photo, and from videos when ffmpeg is installed.
 *
 * Only real work is imported (`completed` or `prior_team`), never demo data,
 * and only with the customer's permission confirmed.
 */
final class ProjectImport
{
    public const string FILE = 'project.json';

    public const string DEFAULT_PHOTO_SOURCE = 'Own photo';

    /** Photo file extensions accepted (HEIC must be exported as JPEG first). */
    private const array IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];

    /** @var list<string> */
    private array $warnings = [];

    /**
     * @param  array<string, mixed>  $data  the validated project.json
     */
    private function __construct(private readonly string $directory, private readonly array $data) {}

    /**
     * Read and check a project folder without changing anything.
     *
     * @return array{import: self|null, errors: list<string>}
     */
    public static function read(string $directory): array
    {
        $path = $directory.DIRECTORY_SEPARATOR.self::FILE;

        if (! File::isFile($path)) {
            return ['import' => null, 'errors' => ['No '.self::FILE.' in the folder.']];
        }

        $data = json_decode(File::get($path), true);

        if (! is_array($data)) {
            return ['import' => null, 'errors' => [self::FILE.' is not valid JSON: '.json_last_error_msg().'.']];
        }

        /** @var array<string, mixed> $data */
        $data['slug'] ??= basename($directory);

        $validator = Validator::make($data, self::rules($directory), [
            'customer_permission.accepted' => 'Confirm the customer agreed to the photos being shown ("customer_permission": true).',
            'type.in' => 'The type must be "completed" (work by the company) or "prior_team" (work by the team before the company existed).',
            'video.url.prohibits' => 'Give the video either as a link ("url") or as a file ("file"), not both.',
        ]);

        if ($validator->fails()) {
            return ['import' => null, 'errors' => array_values($validator->errors()->all())];
        }

        /** @var array<string, mixed> $validated */
        $validated = $validator->validated();

        return ['import' => new self($directory, $validated), 'errors' => []];
    }

    /**
     * @return array<string, mixed>
     */
    private static function rules(string $directory): array
    {
        $image = ['required', 'string', self::fileRule($directory, self::IMAGE_EXTENSIONS)];
        $text = fn (int $max): array => ['nullable', 'string', "max:{$max}"];

        return [
            'title' => ['required', 'string', 'max:160'],
            'slug' => ['required', 'string', 'max:160', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', function (string $attribute, mixed $value, \Closure $fail): void {
                if (Project::query()->withoutGlobalScopes()->where('slug', $value)->where('is_demo', true)->exists()) {
                    $fail("\"{$value}\" is a demo project: choose another slug.");
                }
            }],
            'type' => ['required', Rule::in([ProjectType::Completed->value, ProjectType::PriorTeam->value])],
            'customer_permission' => ['accepted'],
            'service' => ['nullable', 'string', Rule::exists(Service::class, 'slug')],
            'area' => ['nullable', 'string', Rule::exists(Area::class, 'slug')],
            'location_label' => $text(120),
            'completed_on' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'budget_band' => ['nullable', Rule::enum(BudgetBand::class)],
            'show_budget' => ['boolean'],
            'duration_weeks' => ['nullable', 'integer', 'min:1', 'max:520'],
            'property_type' => $text(80),
            'floor_area_m2' => ['nullable', 'integer', 'min:1', 'max:5000'],
            'planning_route' => ['nullable', Rule::enum(PlanningRoute::class)],
            'extra_facts' => ['array', 'max:6'],
            'extra_facts.*.label' => ['required', 'string', 'max:40'],
            'extra_facts.*.value' => ['required', 'string', 'max:80'],
            'summary' => ['required', 'string', 'max:300'],
            'brief' => $text(2000),
            'challenge' => $text(2000),
            'solution' => $text(2000),
            'outcome' => $text(2000),
            'timeline' => ['array', 'max:20'],
            'timeline.*.when' => $text(60),
            'timeline.*.title' => ['required', 'string', 'max:120'],
            'timeline.*.body' => $text(600),
            'timeline.*.photo' => ['nullable', 'string', self::fileRule($directory, self::IMAGE_EXTENSIONS)],
            'timeline.*.photo_alt' => ['required_with:timeline.*.photo', 'nullable', 'string', 'max:200'],
            'photo_source' => $text(500),
            'cover' => ['required', 'array'],
            'cover.file' => $image,
            'cover.alt' => ['required', 'string', 'max:200'],
            'gallery' => ['array', 'max:60'],
            'gallery.*.file' => $image,
            'gallery.*.alt' => ['required', 'string', 'max:200'],
            'gallery.*.caption' => $text(200),
            'before_after' => ['array', 'max:20'],
            'before_after.*.before' => $image,
            'before_after.*.before_alt' => ['required', 'string', 'max:200'],
            'before_after.*.after' => $image,
            'before_after.*.after_alt' => ['required', 'string', 'max:200'],
            'before_after.*.caption' => $text(200),
            'video' => ['nullable', 'array'],
            'video.url' => ['nullable', 'url', 'max:500', 'prohibits:video.file', function (string $attribute, mixed $value, \Closure $fail): void {
                if (is_string($value) && VideoEmbed::parse($value) === null) {
                    $fail('The video link must be a YouTube or Vimeo video.');
                }
            }],
            'video.file' => ['exclude_without:video', 'nullable', 'string', 'required_without:video.url', self::fileRule($directory, ['mp4'])],
            'video.captions' => ['nullable', 'string', self::fileRule($directory, ['vtt'])],
            'video.poster' => ['required_with:video', 'string', self::fileRule($directory, self::IMAGE_EXTENSIONS)],
            'video.poster_alt' => ['nullable', 'string', 'max:200'],
            'video.title' => ['required_with:video', 'string', 'max:160'],
            'video.caption' => $text(500),
            'video.transcript' => $text(20000),
            'featured' => ['boolean'],
            'publish' => ['boolean'],
            'sort_order' => ['integer'],
        ];
    }

    /**
     * A file name (no folders) that exists in the project folder, with one of
     * the given extensions.
     *
     * @param  list<string>  $extensions
     */
    private static function fileRule(string $directory, array $extensions): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) use ($directory, $extensions): void {
            if (! is_string($value)) {
                return;
            }

            if (basename($value) !== $value || ! File::isFile($directory.DIRECTORY_SEPARATOR.$value)) {
                $fail("{$attribute}: \"{$value}\" is not a file in the project folder.");

                return;
            }

            $extension = strtolower(pathinfo($value, PATHINFO_EXTENSION));

            if (! in_array($extension, $extensions, true)) {
                $fail("{$attribute}: \"{$value}\" must be ".implode(', ', $extensions).($extension === 'heic' ? ' (export HEIC photos as JPEG first)' : '').'.');
            }
        };
    }

    public function slug(): string
    {
        return (string) $this->data['slug'];
    }

    public function title(): string
    {
        return (string) $this->data['title'];
    }

    /**
     * Whether a project with this slug already exists (so importing updates it).
     */
    public function exists(): bool
    {
        return Project::query()->withoutGlobalScopes()->where('slug', $this->slug())->exists();
    }

    /**
     * Things worth knowing after an import (nothing blocking).
     *
     * @return list<string>
     */
    public function warnings(): array
    {
        return $this->warnings;
    }

    /**
     * Create or update the project with everything in the folder.
     */
    public function import(): Project
    {
        $existing = Project::query()->withoutGlobalScopes()->where('slug', $this->slug())->first();

        $project = DB::transaction(function () use ($existing): Project {
            $project = $existing ?? new Project;
            $project->fill($this->attributes())->save();

            $project->comparisons()->get()->each->delete();
            $project->timelineSteps()->get()->each->delete();

            foreach ($this->list('timeline') as $order => $step) {
                $project->timelineSteps()->create([
                    'stage_label' => $step['when'] ?? null,
                    'title' => $step['title'],
                    'body' => $step['body'] ?? null,
                    'photo_alt' => $step['photo_alt'] ?? null,
                    'sort_order' => $order,
                ]);
            }

            foreach ($this->list('before_after') as $order => $pair) {
                $project->comparisons()->create(['caption' => $pair['caption'] ?? null, 'sort_order' => $order]);
            }

            return $project;
        });

        $this->attachMedia($project);

        return $project;
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(): array
    {
        $data = $this->data;
        $video = is_array($data['video'] ?? null) ? $data['video'] : [];

        return [
            'type' => $data['type'],
            'title' => $data['title'],
            'slug' => $data['slug'],
            'service_id' => isset($data['service']) ? Service::query()->where('slug', $data['service'])->value('id') : null,
            'area_id' => isset($data['area']) ? Area::query()->where('slug', $data['area'])->value('id') : null,
            'location_label' => $data['location_label'] ?? null,
            'completed_on' => $data['completed_on'] ?? null,
            'budget_band' => $data['budget_band'] ?? null,
            'show_budget' => $data['show_budget'] ?? true,
            'duration_weeks' => $data['duration_weeks'] ?? null,
            'property_type' => $data['property_type'] ?? null,
            'floor_area_m2' => $data['floor_area_m2'] ?? null,
            'planning_route' => $data['planning_route'] ?? null,
            'extra_facts' => ($data['extra_facts'] ?? []) === [] ? null : $data['extra_facts'],
            'summary' => $data['summary'],
            'brief' => $data['brief'] ?? null,
            'challenge' => $data['challenge'] ?? null,
            'solution' => $data['solution'] ?? null,
            'outcome' => $data['outcome'] ?? null,
            'video_url' => $video['url'] ?? null,
            'video_title' => $video['title'] ?? null,
            'video_caption' => $video['caption'] ?? null,
            'video_transcript' => $video['transcript'] ?? null,
            'is_featured' => $data['featured'] ?? false,
            'is_published' => $data['publish'] ?? false,
            'sort_order' => $data['sort_order'] ?? 0,
            'is_demo' => false,
        ];
    }

    private function attachMedia(Project $project): void
    {
        foreach (['cover', 'gallery', Project::VIDEO, Project::VIDEO_POSTER, Project::VIDEO_CAPTIONS] as $collection) {
            $project->clearMediaCollection($collection);
        }

        /** @var array{file: string, alt: string} $cover */
        $cover = $this->data['cover'];
        $this->addPhoto($project, $cover['file'], 'cover', ['alt' => $cover['alt']]);

        foreach ($this->list('gallery') as $order => $photo) {
            $this->addPhoto($project, $photo['file'], 'gallery', ['alt' => $photo['alt'], 'caption' => $photo['caption'] ?? null], $order);
        }

        $comparisons = $project->comparisons()->get()->values();

        foreach ($this->list('before_after') as $order => $pair) {
            /** @var ProjectComparison $comparison */
            $comparison = $comparisons[$order];
            $this->addPhoto($comparison, $pair['before'], 'before', ['alt' => $pair['before_alt']]);
            $this->addPhoto($comparison, $pair['after'], 'after', ['alt' => $pair['after_alt']]);
        }

        $steps = $project->timelineSteps()->get()->values();

        foreach ($this->list('timeline') as $order => $step) {
            if (filled($step['photo'] ?? null)) {
                /** @var ProjectTimelineStep $timelineStep */
                $timelineStep = $steps[$order];
                $this->addPhoto($timelineStep, (string) $step['photo'], ProjectTimelineStep::PHOTO, ['alt' => $step['photo_alt'] ?? null]);
            }
        }

        $video = is_array($this->data['video'] ?? null) ? $this->data['video'] : null;

        if ($video !== null) {
            $this->addPhoto($project, (string) $video['poster'], Project::VIDEO_POSTER, ['alt' => $video['poster_alt'] ?? $video['title']]);

            if (filled($video['file'] ?? null)) {
                $project->addMedia($this->cleanVideo((string) $video['file']))
                    ->usingFileName((string) $video['file'])
                    ->toMediaCollection(Project::VIDEO);
            }

            if (filled($video['captions'] ?? null)) {
                $project->addMedia($this->path((string) $video['captions']))
                    ->preservingOriginal()
                    ->toMediaCollection(Project::VIDEO_CAPTIONS);
            }
        }
    }

    /**
     * Add a photo with its location and camera data removed (and turned the
     * right way up first, as phones record rotation in that data).
     *
     * @param  Project|ProjectComparison|ProjectTimelineStep  $owner
     * @param  array<string, string|null>  $properties
     */
    private function addPhoto(object $owner, string $file, string $collection, array $properties, int $order = 0): void
    {
        $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        $clean = $this->temporaryPath($extension === 'jpeg' ? 'jpg' : $extension);

        Image::load($this->path($file))->quality(90)->save($clean);

        $owner->addMedia($clean)
            ->usingFileName($file)
            ->withCustomProperties(array_filter([
                ...$properties,
                'source' => (string) ($this->data['photo_source'] ?? self::DEFAULT_PHOTO_SOURCE),
                'is_own_work' => true,
            ], fn (mixed $value): bool => $value !== null))
            ->setOrder($order + 1)
            ->toMediaCollection($collection);
    }

    /**
     * A copy of the video without its metadata (which can include where it was
     * filmed), arranged to start playing before it has fully downloaded.
     * Without ffmpeg the video is copied as it is, with a warning.
     */
    private function cleanVideo(string $file): string
    {
        $clean = $this->temporaryPath('mp4');
        $ffmpeg = (new ExecutableFinder)->find('ffmpeg');

        if ($ffmpeg !== null) {
            $result = Process::timeout(600)->run([
                $ffmpeg, '-y', '-loglevel', 'error', '-i', $this->path($file),
                '-map', '0', '-map_metadata', '-1', '-c', 'copy', '-movflags', '+faststart', $clean,
            ]);

            if ($result->successful()) {
                return $clean;
            }

            $this->warnings[] = "{$file}: ffmpeg could not clean the video (".trim($result->errorOutput()).'); it was imported as it is.';
        } else {
            $this->warnings[] = "{$file}: ffmpeg is not installed, so the video keeps its metadata, which can include where it was filmed.";
        }

        File::copy($this->path($file), $clean);

        return $clean;
    }

    private function temporaryPath(string $extension): string
    {
        return sys_get_temp_dir().DIRECTORY_SEPARATOR.'solta-import-'.Str::random(20).'.'.$extension;
    }

    private function path(string $file): string
    {
        return $this->directory.DIRECTORY_SEPARATOR.$file;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function list(string $key): array
    {
        $items = $this->data[$key] ?? [];

        return is_array($items) ? array_values(array_filter($items, 'is_array')) : [];
    }
}

<?php

namespace App\Support\ReviewImages;

use App\Enums\AreaType;
use App\Enums\PageSectionType;
use App\Models\Area;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\Project;
use App\Models\ProjectComparison;
use App\Models\Service;
use App\Support\OwnershipWording;
use App\Support\PublicCache;
use Closure;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use RuntimeException;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Stock photos from Unsplash or Pexels so the site can be reviewed locally
 * with real-looking imagery. Every file is flagged `review_only`, credited to
 * its photographer, never presented as Solta's work (is_own_work = false),
 * kept out of git, refused in production and blocked by the launch check.
 */
final class ReviewImages
{
    public const string FLAG = 'review_only';

    /** Hero and background images: at least this wide. */
    public const int HERO_WIDTH = 2400;

    public const int CARD_WIDTH = 1600;

    /** Search subjects for each service slug; others use the service name. */
    private const array SERVICE_QUERIES = [
        'house-extensions' => ['modern rear extension bifold doors', 'house extension roof lantern', 'single storey extension glass doors garden', 'modern flat roof extension skylights', 'bright modern house extension glass doors'],
        'loft-conversions' => ['bright attic bedroom skylight', 'loft bedroom roof window', 'attic room interior'],
        'garage-conversions' => ['converted garage home office', 'bright home office interior', 'home office interior'],
        'house-renovations' => ['bright renovated living room', 'renovated victorian house interior', 'bright modern living room interior'],
        'kitchen-renovations' => ['modern kitchen renovation', 'bright new kitchen interior', 'modern kitchen'],
        'bathroom-renovations' => ['modern bathroom renovation', 'bright new bathroom interior', 'modern bathroom'],
        'internal-alterations' => ['bright open plan living room', 'open plan kitchen living room', 'open plan living room'],
        'groundworks-foundations' => ['concrete foundation formwork', 'house foundation concrete', 'excavator construction site'],
        'brickwork-masonry' => ['new brick wall pointing', 'brickwork detail', 'brick wall'],
        'commercial-refurbishments' => ['bright modern office interior', 'refurbished office interior', 'modern shop interior'],
        'roofing' => ['new slate roof', 'roof tiles house', 'roof tiles'],
    ];

    /**
     * Photos whose descriptions or tags mention any of these are skipped:
     * no identifiable people, no rubble or demolition, and no night, festive
     * or winter shots (bright, finished, daytime spaces read better). Matched as whole words, case-insensitive.
     */
    public const array EXCLUDED_TERMS = [
        'person', 'people', 'man', 'men', 'woman', 'women', 'boy', 'girl', 'child', 'children', 'kid', 'kids',
        'worker', 'workers', 'builder', 'builders', 'labourer', 'laborer', 'crowd', 'portrait', 'face', 'selfie',
        'hand', 'hands', 'guy', 'lady', 'family', 'couple', 'standing', 'sitting', 'holding',
        'rubble', 'debris', 'demolition', 'demolished', 'ruin', 'ruins', 'abandoned', 'derelict', 'damaged', 'messy',
        // Daytime only: no night, festive or wintry shots.
        'night', 'nighttime', 'evening', 'dusk', 'sunset', 'dark', 'christmas', 'xmas', 'festive', 'snow', 'snowy', 'winter',
        // Not work a local builder shows.
        'mall', 'malls', 'escalator', 'escalators',
    ];

    /** Landmark searches for areas whose name alone matches loosely (by area name). */
    private const array AREA_QUERIES = [
        'Luton' => ['Wardown Park Luton', 'Luton Hoo', 'Luton town hall', 'Luton Bedfordshire town'],
    ];

    private const string TEMP_DIRECTORY = 'app/review-images';

    /** The area seeded first (with the home hero, About and services). */
    private const string FIRST_AREA = 'Luton';

    /** Inspiration photos per service (local review). */
    public const int INSPIRATION_PER_SERVICE = 4;

    /** Demo project covers seeded in the first batch. */
    private const int FIRST_COVERS = 4;

    /** @var array<string, list<StockPhoto>> */
    private array $searches = [];

    private ?int $limit = null;

    /** @var array<string, bool> photo IDs replaced with --redo: never chosen again (persisted) */
    private array $rejectedIds = [];

    /** Remembered across runs, so a replaced photo is never picked again. */
    public static function rejectedFile(): string
    {
        return (string) config('solta.review_images_rejected_file', storage_path('app/review-images-rejected.json'));
    }

    /**
     * @return array<string, bool>
     */
    public static function rejected(): array
    {
        $ids = json_decode((string) @file_get_contents(self::rejectedFile()), true);

        return is_array($ids) ? array_fill_keys(array_map('strval', $ids), true) : [];
    }

    /**
     * @param  list<string>  $ids
     */
    public static function reject(array $ids): void
    {
        $all = array_keys([...self::rejected(), ...array_fill_keys($ids, true)]);
        sort($all);
        file_put_contents(self::rejectedFile(), json_encode($all, JSON_PRETTY_PRINT));
    }

    /** @var array<string, bool> photo IDs already used (none twice) */
    private array $usedIds = [];

    public function __construct(private StockPhotoSource $source) {}

    public static function fromConfig(): ?self
    {
        $unsplash = (string) config('services.unsplash.access_key');
        $pexels = (string) config('services.pexels.api_key');

        return match (true) {
            $unsplash !== '' => new self(new UnsplashPhotos($unsplash)),
            $pexels !== '' => new self(new PexelsPhotos($pexels)),
            default => null,
        };
    }

    public function sourceName(): string
    {
        return $this->source->name();
    }

    /**
     * Fill empty slots in priority order (home hero, About, services, Luton,
     * four demo project covers, then the rest). Slots that already have an
     * image (review or real) are left alone, so later runs carry on. With a
     * limit, the run stops before making more API requests than that.
     *
     * @param  Closure(string): void  $report
     * @return array{added: int, skipped: int, missing: int, left: list<string>, requests: int}
     */
    public function seed(Closure $report, ?int $limit = null): array
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Review images are for local review only and cannot be added in production.');
        }

        $directory = storage_path(self::TEMP_DIRECTORY);
        File::ensureDirectoryExists($directory);
        $this->limit = $limit;
        $this->usedIds = [...self::rejected(), ...$this->rejectedIds, ...self::existing()->mapWithKeys(fn (Media $media): array => [(string) $media->getCustomProperty('photo_id') => true])->all()];
        $counts = ['added' => 0, 'skipped' => 0, 'missing' => 0, 'left' => [], 'requests' => 0];
        $slots = $this->slots();

        try {
            foreach ($slots as $index => $slot) {
                if (($slot['filled'])()) {
                    $counts['skipped']++;

                    continue;
                }

                try {
                    $photo = $this->pick($slot['queries'], $slot['minWidth'], $slot['mention']);

                    if ($photo !== null) {
                        $this->spend($this->source->downloadCost());
                    }
                } catch (BudgetReached) {
                    $counts['left'] = array_values(array_map(
                        fn (array $remaining): string => $remaining['label'],
                        array_filter(array_slice($slots, $index), fn (array $remaining): bool => ! ($remaining['filled'])()),
                    ));

                    break;
                }

                if ($photo === null) {
                    $counts['missing']++;
                    $report("  no suitable photo: {$slot['label']}");

                    continue;
                }

                $path = $this->source->download($photo, $slot['minWidth'], $directory);
                $alt = self::altText($photo->description, $slot['subject']);
                ($slot['attach'])($path, $photo, $alt);
                $this->usedIds[$photo->id] = true;
                $counts['added']++;
                $report("  {$slot['label']}: \"{$alt}\" by {$photo->photographer}, {$photo->pageUrl}");
            }
        } finally {
            $counts['requests'] = $this->source->requestsMade();
            File::deleteDirectory($directory);
            PublicCache::flush();
        }

        return $counts;
    }

    /**
     * Stop before a request would go over the run's limit, or over what the
     * API says is left this hour.
     *
     * @throws BudgetReached
     */
    private function spend(int $requests): void
    {
        if ($requests === 0) {
            return;
        }

        $made = $this->source->requestsMade();
        $remaining = $this->source->requestsRemaining();

        if (($this->limit !== null && $made + $requests > $this->limit) || ($remaining !== null && $remaining < $requests)) {
            throw new BudgetReached;
        }
    }

    /**
     * Delete every review-only image (any environment).
     */
    public static function remove(): int
    {
        $media = self::existing();
        $media->each(fn (Media $item) => $item->delete());
        File::deleteDirectory(storage_path(self::TEMP_DIRECTORY));
        PublicCache::flush();

        return $media->count();
    }

    /**
     * @return Collection<int, Media>
     */
    public static function existing(): Collection
    {
        return Media::query()->get()->filter(fn (Media $media): bool => $media->getCustomProperty(self::FLAG) === true)->values();
    }

    /**
     * Descriptive alt text from the photo's own description, or the slot's
     * subject. Never wording that claims the work as ours.
     */
    public static function altText(?string $description, string $subject): string
    {
        $alt = Str::of((string) $description)->squish()->rtrim('.')->limit(150, '')->ucfirst()->toString();

        return $alt === '' || OwnershipWording::claimsOwnership($alt) ? $subject : $alt;
    }

    /**
     * @return list<array{priority: int, label: string, subject: string, queries: list<string>, mention: list<string>, minWidth: int, filled: Closure(): bool, target: Closure(): ?Media, attach: Closure(string, StockPhoto, string): void}>
     */
    private function slots(): array
    {
        $slots = [];

        $home = PageSection::query()->where('page', 'home')->where('type', PageSectionType::Hero)->first();

        if ($home !== null) {
            $slots[] = [
                'priority' => 0,
                'label' => 'Home hero',
                'subject' => 'Modern house extension',
                'queries' => ['modern house extension architecture', 'loft conversion interior architecture'],
                'mention' => [],
                'minWidth' => self::HERO_WIDTH,
                'filled' => fn (): bool => $home->fresh()?->getFirstMedia(PageSection::BACKGROUND) !== null,
                'target' => fn (): ?Media => $home->fresh()?->getFirstMedia(PageSection::BACKGROUND),
                'attach' => function (string $path, StockPhoto $photo) use ($home): void {
                    // Decorative background: no alt text (see the home hero).
                    $media = $home->attachBackground($path, $photo->credit());
                    self::flag($media, $photo);
                },
            ];
        }

        foreach (Service::query()->orderBy('sort_order')->orderBy('name')->get() as $service) {
            $queries = self::SERVICE_QUERIES[$service->slug] ?? ["{$service->name} building work"];
            $slots[] = ['priority' => 2] + $this->heroSlot("Service: {$service->name}", $service, $service->name, $queries);

            // "Ideas & inspiration" strip: credited stock photos, never our work.
            foreach (range(1, self::INSPIRATION_PER_SERVICE) as $number) {
                $slots[] = ['priority' => 4] + $this->inspirationSlot($service, $number, [...array_reverse($queries), ...$queries]);
            }
        }

        foreach (Area::query()->with('parent')->orderBy('type')->orderBy('name')->get() as $area) {
            $parent = $area->parent?->name;
            $queries = match ($area->type) {
                // Broadening searches: small towns often have few photos.
                AreaType::Town => array_values(array_filter([$parent ? "{$area->name} {$parent}" : null, "{$area->name} England", $area->name, $parent ? "{$parent} England" : null, 'English town high street'])),
                AreaType::County => ["{$area->name} countryside England", "{$area->name} England", $area->name, 'English countryside village'],
                default => ["{$area->name} skyline", "{$area->name} England"],
            };
            $queries = [...(self::AREA_QUERIES[$area->name] ?? []), ...$queries];
            // Only photos that name the place (or its county) in their description or tags.
            $slots[] = ['priority' => $area->name === self::FIRST_AREA ? 3 : 8] + $this->heroSlot("Area: {$area->name}", $area, "View of {$area->name}", $queries, array_values(array_filter([$area->name, $parent])));
        }

        $about = Page::query()->where('slug', Page::ABOUT_SLUG)->first();

        if ($about !== null) {
            $slots[] = ['priority' => 1] + $this->heroSlot('About page', $about, 'Building tools and plans on a workbench', ['construction tools blueprints', 'building plans tools materials']);
        }

        foreach (Project::query()->withoutGlobalScopes()->where('is_demo', true)->with('service')->orderBy('id')->get()->values() as $position => $project) {
            $subject = $project->service->name ?? $project->title;
            $queries = [$project->title, "{$subject} finished"];

            $slots[] = ['priority' => $position < self::FIRST_COVERS ? 4 : 5] + $this->plainSlot("Demo project cover: {$project->title}", $project, 'cover', $project->title, $queries);

            foreach ([1, 2] as $number) {
                $slots[] = ['priority' => 6] + $this->plainSlot("Demo project gallery {$number}: {$project->title}", $project, 'gallery', $project->title, $queries, slot: $number);
            }
        }

        foreach (ProjectComparison::query()->withoutGlobalScopes()->where('is_demo', true)->with('project.service')->get() as $comparison) {
            $subject = $comparison->project->service->name ?? $comparison->caption ?? 'Renovation';
            $slots[] = ['priority' => 7] + $this->plainSlot("Demo before: {$comparison->caption}", $comparison, 'before', "{$subject} before work", ["{$subject} before renovation", 'old room before renovation']);
            $slots[] = ['priority' => 7] + $this->plainSlot("Demo after: {$comparison->caption}", $comparison, 'after', "{$subject} after work", ["{$subject} after renovation", "modern {$subject}"]);
        }

        // Stable sort: priority first, then the order above.
        usort($slots, fn (array $a, array $b): int => $a['priority'] <=> $b['priority']);

        return $slots;
    }

    /**
     * @param  Service|Area|Page  $model
     * @param  list<string>  $queries
     * @param  list<string>  $mention  the photo's description or tags must name one of these (area photos)
     * @return array{label: string, subject: string, queries: list<string>, mention: list<string>, minWidth: int, filled: Closure(): bool, target: Closure(): ?Media, attach: Closure(string, StockPhoto, string): void}
     */
    private function heroSlot(string $label, HasMedia $model, string $subject, array $queries, array $mention = []): array
    {
        return [
            'label' => $label,
            'subject' => $subject,
            'queries' => $queries,
            'mention' => $mention,
            'minWidth' => self::HERO_WIDTH,
            'filled' => fn (): bool => $model->fresh()?->getMedia('hero')->isNotEmpty() === true,
            'target' => fn (): ?Media => $model->fresh()?->getFirstMedia('hero'),
            'attach' => function (string $path, StockPhoto $photo, string $alt) use ($model): void {
                $media = $model->attachHeroImage($path, $photo->credit(), $alt, isOwnWork: false);
                self::flag($media, $photo);
                $model->unsetRelation('media');
            },
        ];
    }

    /**
     * @param  list<string>  $queries
     * @return array{label: string, subject: string, queries: list<string>, mention: list<string>, minWidth: int, filled: Closure(): bool, target: Closure(): ?Media, attach: Closure(string, StockPhoto, string): void}
     */
    private function plainSlot(string $label, Project|ProjectComparison $model, string $collection, string $subject, array $queries, int $slot = 1): array
    {
        return [
            'label' => $label,
            'subject' => $subject,
            'queries' => $queries,
            'mention' => [],
            'minWidth' => self::CARD_WIDTH,
            'filled' => fn (): bool => $model->fresh()?->getMedia($collection)->count() >= $slot,
            'target' => fn (): ?Media => $model->fresh()?->getMedia($collection)->get($slot - 1),
            'attach' => function (string $path, StockPhoto $photo, string $alt) use ($model, $collection): void {
                $media = $model->addMedia($path)
                    ->withCustomProperties(['source' => $photo->credit(), 'alt' => $alt, 'is_own_work' => false])
                    ->toMediaCollection($collection);
                self::flag($media, $photo);
            },
        ];
    }

    private function deleteIfReview(?Media $media): bool
    {
        if ($media === null || $media->getCustomProperty(self::FLAG) !== true) {
            return false;
        }

        $this->rejectedIds[(string) $media->getCustomProperty('photo_id')] = true;
        $media->delete();

        return true;
    }

    /**
     * @param  list<string>  $names
     */
    public static function mentions(StockPhoto $photo, array $names): bool
    {
        if ($names === []) {
            return true;
        }

        $text = strtolower($photo->keywords.' '.$photo->description);

        foreach ($names as $name) {
            if (str_contains($text, strtolower($name))) {
                return true;
            }
        }

        return false;
    }

    public static function excluded(StockPhoto $photo): bool
    {
        $pattern = '/\\b('.implode('|', array_map(fn (string $term): string => preg_quote($term, '/'), self::EXCLUDED_TERMS)).')\\b/i';

        return (bool) preg_match($pattern, $photo->keywords.' '.$photo->description);
    }

    /**
     * Delete the review-only images in slots whose label contains any of the
     * given texts (case-insensitive), so the next seed run replaces them.
     * Real images are never touched.
     *
     * @param  list<string>  $labels
     * @return list<string> the labels of the slots cleared
     */
    public function clearSlots(array $labels): array
    {
        // Find every image first, then delete: slots in a collection are
        // numbered by position, so deleting as we go would shift the rest.
        $targets = [];

        foreach ($this->slots() as $slot) {
            foreach ($labels as $label) {
                if ($label !== '' && str_contains(strtolower($slot['label']), strtolower($label))) {
                    $media = ($slot['target'])();

                    if ($media !== null && $media->getCustomProperty(self::FLAG) === true) {
                        $targets[$media->id] = [$slot['label'], $media];
                    }

                    break;
                }
            }
        }

        $cleared = [];

        foreach ($targets as [$label, $media]) {
            if ($this->deleteIfReview($media)) {
                $cleared[] = $label;
            }
        }

        self::reject(array_keys($this->rejectedIds));

        PublicCache::flush();

        return $cleared;
    }

    /**
     * @param  list<string>  $queries
     * @return array{label: string, subject: string, queries: list<string>, mention: list<string>, minWidth: int, filled: Closure(): bool, target: Closure(): ?Media, attach: Closure(string, StockPhoto, string): void}
     */
    private function inspirationSlot(Service $service, int $number, array $queries): array
    {
        return [
            'label' => "Inspiration {$number}: {$service->name}",
            'subject' => $service->name,
            'queries' => array_values(array_unique($queries)),
            'mention' => [],
            'minWidth' => self::CARD_WIDTH,
            'filled' => fn (): bool => $service->fresh()?->getMedia('inspiration')->count() >= $number,
            'target' => fn (): ?Media => $service->fresh()?->getMedia('inspiration')->get($number - 1),
            'attach' => function (string $path, StockPhoto $photo, string $alt) use ($service): void {
                $media = $service->addMedia($path)
                    ->withCustomProperties([
                        'source' => $photo->credit(),
                        'alt' => $alt,
                        'caption' => $alt,
                        'credit' => $photo->photographer,
                        'is_own_work' => false,
                    ])
                    ->toMediaCollection('inspiration');
                self::flag($media, $photo);
            },
        ];
    }

    private static function flag(Media $media, StockPhoto $photo): void
    {
        $media->setCustomProperty(self::FLAG, true)
            ->setCustomProperty('photo_id', $photo->id)
            ->setCustomProperty('provider', $photo->provider)
            ->setCustomProperty('photographer', $photo->photographer)
            ->setCustomProperty('photographer_url', $photo->photographerUrl)
            ->setCustomProperty('source_url', $photo->pageUrl)
            ->save();
    }

    /**
     * The first unused photo, wide enough, from the first query with one.
     *
     * @param  list<string>  $queries
     * @param  list<string>  $mention  when set, the photo must name one of these
     *
     * @throws BudgetReached
     */
    private function pick(array $queries, int $minWidth, array $mention = []): ?StockPhoto
    {
        foreach ($queries as $query) {
            if (! isset($this->searches[$query])) {
                $this->spend(1 + $this->source->downloadCost());
                $this->searches[$query] = $this->source->search($query);
            }

            foreach ($this->searches[$query] as $photo) {
                if (! isset($this->usedIds[$photo->id]) && $photo->width >= $minWidth && ! self::excluded($photo) && self::mentions($photo, $mention)) {
                    return $photo;
                }
            }
        }

        return null;
    }
}

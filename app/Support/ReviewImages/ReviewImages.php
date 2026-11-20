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
        'house-extensions' => ['modern house extension glass doors', 'house extension construction', 'rear extension house'],
        'loft-conversions' => ['loft conversion bedroom skylight', 'attic bedroom skylight', 'attic room interior'],
        'garage-conversions' => ['converted garage home office', 'garage conversion room', 'home office interior', 'garage interior'],
        'house-renovations' => ['house renovation interior', 'home renovation work', 'renovation interior'],
        'kitchen-renovations' => ['modern kitchen renovation', 'new kitchen interior', 'modern kitchen'],
        'bathroom-renovations' => ['modern bathroom renovation', 'new bathroom interior', 'modern bathroom'],
        'internal-alterations' => ['open plan living room renovation', 'interior wall renovation', 'open plan living room'],
        'groundworks-foundations' => ['excavator groundworks foundations', 'construction site foundations', 'excavator construction site'],
        'brickwork-masonry' => ['bricklayer building brick wall', 'brickwork construction', 'brick wall construction'],
        'commercial-refurbishments' => ['office refurbishment construction', 'commercial interior fit out', 'office interior renovation'],
        'roofing' => ['roofer slate roof', 'roof tiles construction', 'roof tiles'],
    ];

    /** Landmark searches for areas whose name alone matches loosely (by area name). */
    private const array AREA_QUERIES = [
        'Luton' => ['Wardown Park Luton', 'Luton Hoo', 'Luton town hall', 'Luton Bedfordshire town'],
    ];

    private const string TEMP_DIRECTORY = 'app/review-images';

    /** The area seeded first (with the home hero, About and services). */
    private const string FIRST_AREA = 'Luton';

    /** Demo project covers seeded in the first batch. */
    private const int FIRST_COVERS = 4;

    /** @var array<string, list<StockPhoto>> */
    private array $searches = [];

    private ?int $limit = null;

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
        $this->usedIds = self::existing()->mapWithKeys(fn (Media $media): array => [(string) $media->getCustomProperty('photo_id') => true])->all();
        $counts = ['added' => 0, 'skipped' => 0, 'missing' => 0, 'left' => [], 'requests' => 0];
        $slots = $this->slots();

        try {
            foreach ($slots as $index => $slot) {
                if (($slot['filled'])()) {
                    $counts['skipped']++;

                    continue;
                }

                try {
                    $photo = $this->pick($slot['queries'], $slot['minWidth']);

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
     * @return list<array{priority: int, label: string, subject: string, queries: list<string>, minWidth: int, filled: Closure(): bool, attach: Closure(string, StockPhoto, string): void}>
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
                'minWidth' => self::HERO_WIDTH,
                'filled' => fn (): bool => $home->fresh()?->getFirstMedia(PageSection::BACKGROUND) !== null,
                'attach' => function (string $path, StockPhoto $photo) use ($home): void {
                    // Decorative background: no alt text (see the home hero).
                    $media = $home->attachBackground($path, $photo->credit());
                    self::flag($media, $photo);
                },
            ];
        }

        foreach (Service::query()->orderBy('sort_order')->orderBy('name')->get() as $service) {
            $slots[] = ['priority' => 2] + $this->heroSlot("Service: {$service->name}", $service, $service->name, self::SERVICE_QUERIES[$service->slug] ?? ["{$service->name} building work"]);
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
            $slots[] = ['priority' => $area->name === self::FIRST_AREA ? 3 : 8] + $this->heroSlot("Area: {$area->name}", $area, "View of {$area->name}", $queries);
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
     * @return array{label: string, subject: string, queries: list<string>, minWidth: int, filled: Closure(): bool, attach: Closure(string, StockPhoto, string): void}
     */
    private function heroSlot(string $label, HasMedia $model, string $subject, array $queries): array
    {
        return [
            'label' => $label,
            'subject' => $subject,
            'queries' => $queries,
            'minWidth' => self::HERO_WIDTH,
            'filled' => fn (): bool => $model->getMedia('hero')->isNotEmpty(),
            'attach' => function (string $path, StockPhoto $photo, string $alt) use ($model): void {
                $media = $model->attachHeroImage($path, $photo->credit(), $alt, isOwnWork: false);
                self::flag($media, $photo);
                $model->unsetRelation('media');
            },
        ];
    }

    /**
     * @param  list<string>  $queries
     * @return array{label: string, subject: string, queries: list<string>, minWidth: int, filled: Closure(): bool, attach: Closure(string, StockPhoto, string): void}
     */
    private function plainSlot(string $label, Project|ProjectComparison $model, string $collection, string $subject, array $queries, int $slot = 1): array
    {
        return [
            'label' => $label,
            'subject' => $subject,
            'queries' => $queries,
            'minWidth' => self::CARD_WIDTH,
            'filled' => fn (): bool => $model->fresh()?->getMedia($collection)->count() >= $slot,
            'attach' => function (string $path, StockPhoto $photo, string $alt) use ($model, $collection): void {
                $media = $model->addMedia($path)
                    ->withCustomProperties(['source' => $photo->credit(), 'alt' => $alt, 'is_own_work' => false])
                    ->toMediaCollection($collection);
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
     *
     * @throws BudgetReached
     */
    private function pick(array $queries, int $minWidth): ?StockPhoto
    {
        foreach ($queries as $query) {
            if (! isset($this->searches[$query])) {
                $this->spend(1 + $this->source->downloadCost());
                $this->searches[$query] = $this->source->search($query);
            }

            foreach ($this->searches[$query] as $photo) {
                if (! isset($this->usedIds[$photo->id]) && $photo->width >= $minWidth) {
                    return $photo;
                }
            }
        }

        return null;
    }
}

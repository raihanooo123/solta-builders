<?php

namespace App\Models;

use App\Enums\PageSectionType;
use App\Models\Concerns\FlushesPublicCache;
use App\Models\Concerns\HasFaqs;
use App\Models\Concerns\HasSeoMeta;
use App\Models\Concerns\RecordsAdminActivity;
use Database\Factories\PageSectionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * @property int $id
 * @property string $page
 * @property PageSectionType $type
 * @property int $sort_order
 * @property bool $is_enabled
 * @property bool $is_draft
 * @property string|null $eyebrow
 * @property string|null $heading
 * @property string|null $intro
 * @property string|null $cta_label
 * @property list<array{title?: string, body?: string}>|null $items
 * @property array<string, mixed>|null $options
 * @property array<string, mixed>|null $draft_snapshot
 *
 * An editable, reorderable section of a page (home, services index) or of the
 * service-page template. SEO fields for a non-model page (e.g. the services
 * index) live on that page's hero section (seoMeta).
 * The hero may have a background image; it is shown only when its source or
 * licence is recorded, and it is always decorative, never presented as our work.
 */
#[Fillable(['page', 'type', 'sort_order', 'is_enabled', 'eyebrow', 'heading', 'intro', 'cta_label', 'items', 'options'])]
class PageSection extends Model implements HasMedia
{
    /** @use HasFactory<PageSectionFactory> */
    use FlushesPublicCache, HasFactory, HasFaqs, HasSeoMeta, InteractsWithMedia, RecordsAdminActivity;

    public const string BACKGROUND = 'background';

    /**
     * Text fields the draft seeder writes. A section is a draft while any of
     * them still holds the seeded text (compared with draft_snapshot).
     */
    public const array DRAFT_FIELDS = ['eyebrow', 'heading', 'intro', 'items', 'teaser_heading'];

    /** Rendition widths for the hero background. */
    public const array BACKGROUND_WIDTHS = [480, 640, 960, 1280, 1600, 1920];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => PageSectionType::class,
            'is_enabled' => 'boolean',
            'is_draft' => 'boolean',
            'items' => 'array',
            'options' => 'array',
            'draft_snapshot' => 'array',
        ];
    }

    protected static function booted(): void
    {
        // Recalculated on every save: cleared once no seeded draft text remains.
        static::saving(function (self $section): void {
            $section->is_draft = $section->draftFields() !== [];
        });
    }

    /**
     * Fields that still hold the seeded draft text (blank fields don't count).
     *
     * @return list<string>
     */
    public function draftFields(): array
    {
        $snapshot = $this->draft_snapshot ?? [];
        $fields = [];

        foreach (self::DRAFT_FIELDS as $field) {
            if (! array_key_exists($field, $snapshot)) {
                continue;
            }

            $current = $field === 'teaser_heading' ? ($this->options['teaser_heading'] ?? null) : $this->getAttribute($field);

            if (filled($current) && $current == $snapshot[$field]) {
                $fields[] = $field;
            }
        }

        return $fields;
    }

    /**
     * Published FAQs that still hold their seeded draft question and answer.
     *
     * @return list<Faq>
     */
    public function draftFaqs(): array
    {
        /** @var list<array{id: int, question: string, answer: string}> $seeded */
        $seeded = $this->draft_snapshot['faqs'] ?? [];
        $drafts = [];

        foreach ($seeded as $draft) {
            $faq = $this->faqs()->published()->find($draft['id']);

            if ($faq instanceof Faq && $faq->question === $draft['question'] && $faq->answer === $draft['answer']) {
                $drafts[] = $faq;
            }
        }

        return $drafts;
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::BACKGROUND)
            ->singleFile()
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp', 'image/avif']);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        foreach (self::BACKGROUND_WIDTHS as $width) {
            $this->addMediaConversion("w{$width}")
                ->performOnCollections(self::BACKGROUND)
                ->fit(Fit::Max, $width, $width)
                ->format('webp')
                ->quality(72);
        }
    }

    /**
     * Enabled sections of a page, in order.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forPage(Builder $query, string $page): void
    {
        $query->where('page', $page)->where('is_enabled', true)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * An option for this section's type, or its default.
     */
    public function option(string $key): mixed
    {
        $defaults = $this->type->defaultOptions();

        return array_key_exists($key, $defaults)
            ? ($this->options[$key] ?? $defaults[$key])
            : null;
    }

    /**
     * The hero background, only when its source or licence has been recorded.
     */
    public function background(): ?Media
    {
        $media = $this->getFirstMedia(self::BACKGROUND);

        return $media !== null && filled($media->getCustomProperty('source')) ? $media : null;
    }

    /**
     * Attach a background image. The source or licence is required.
     */
    public function attachBackground(string $path, string $source): Media
    {
        if (blank($source)) {
            throw new \InvalidArgumentException('A source or licence is required for a background image.');
        }

        return $this->addMedia($path)
            ->preservingOriginal()
            ->withCustomProperties(['source' => trim($source)])
            ->toMediaCollection(self::BACKGROUND);
    }
}

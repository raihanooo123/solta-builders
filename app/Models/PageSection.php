<?php

namespace App\Models;

use App\Enums\PageSectionType;
use App\Models\Concerns\FlushesPublicCache;
use App\Models\Concerns\HasFaqs;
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
 * @property string|null $eyebrow
 * @property string|null $heading
 * @property string|null $intro
 * @property string|null $cta_label
 * @property list<array{title?: string, body?: string}>|null $items
 * @property array<string, mixed>|null $options
 * @property array<string, mixed>|null $draft_snapshot
 *
 * An editable, reorderable section of a page (the home page for now).
 * The hero may have a background image; it is shown only when its source or
 * licence is recorded, and it is always decorative, never presented as our work.
 */
#[Fillable(['page', 'type', 'sort_order', 'is_enabled', 'eyebrow', 'heading', 'intro', 'cta_label', 'items', 'options'])]
class PageSection extends Model implements HasMedia
{
    /** @use HasFactory<PageSectionFactory> */
    use FlushesPublicCache, HasFactory, HasFaqs, InteractsWithMedia;

    public const string BACKGROUND = 'background';

    /** Rendition widths for the hero background. */
    public const array BACKGROUND_WIDTHS = [640, 960, 1280, 1600, 1920];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => PageSectionType::class,
            'is_enabled' => 'boolean',
            'items' => 'array',
            'options' => 'array',
            'draft_snapshot' => 'array',
        ];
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

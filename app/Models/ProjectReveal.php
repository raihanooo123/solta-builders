<?php

namespace App\Models;

use App\Data\Home\ImageData;
use App\Models\Concerns\FlushesPublicCache;
use App\Models\Concerns\HasPortfolioImages;
use App\Models\Concerns\IsDemoContent;
use App\Models\Concerns\RecordsAdminActivity;
use App\Support\Portfolio\RevealFrame;
use Carbon\CarbonImmutable;
use Database\Factories\ProjectRevealFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;
use Spatie\MediaLibrary\HasMedia;

/**
 * A project's X-ray Reveal: the finished photo and an aligned photo from the
 * same viewpoint before the finishes, with up to three labelled pins.
 *
 * Publishing is gated. Each check (alignment confirmed, pins checked,
 * preview seen, published) records the fingerprint it was made against:
 * changing a photo, the crop or the alignment voids the alignment check, the
 * pin check and the preview; changing a pin voids the preview. A reveal is
 * only shown while its published fingerprint still matches.
 *
 * @property array<string, mixed>|null $finished_frame
 * @property array<string, mixed>|null $behind_frame
 * @property array<int, mixed>|null $pins Raw JSON; read through pinList()
 * @property CarbonImmutable|null $published_at
 */
#[Fillable([
    'project_id', 'finished_frame', 'behind_frame', 'pins', 'alignment_confirmed_for',
    'pins_checked_for', 'previewed_for', 'published_for', 'published_at', 'is_demo',
])]
class ProjectReveal extends Model implements HasMedia
{
    /** @use HasFactory<ProjectRevealFactory> */
    use FlushesPublicCache, HasFactory, HasPortfolioImages, IsDemoContent, RecordsAdminActivity;

    public const int MAX_PINS = 3;

    public const int PIN_TEXT_MAX = 60;

    /** Gate keys, in the order the editor works through them. */
    public const array GATES = ['photos', 'processing', 'coverage', 'alignment', 'pins', 'preview'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'finished_frame' => 'array',
            'behind_frame' => 'array',
            'pins' => 'array',
            'published_at' => 'immutable_datetime',
        ];
    }

    public function registerMediaCollections(): void
    {
        $images = ['image/jpeg', 'image/png', 'image/webp', 'image/avif'];

        $this->addMediaCollection('finished')->singleFile()->acceptsMimeTypes($images);
        $this->addMediaCollection('behind')->singleFile()->acceptsMimeTypes($images);
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /** The crop of the finished photo: shift and zoom only. */
    public function finishedFrame(): RevealFrame
    {
        return RevealFrame::fromArray($this->finished_frame)->withoutRotation();
    }

    /** The behind-the-finish photo, aligned to the finished frame. */
    public function behindFrame(): RevealFrame
    {
        return RevealFrame::fromArray($this->behind_frame);
    }

    /**
     * @return list<array{text: string, x: float, y: float}>
     */
    public function pinList(): array
    {
        return array_values(array_map(fn (array $pin): array => [
            'text' => trim((string) ($pin['text'] ?? '')),
            'x' => round((float) ($pin['x'] ?? 0), 2),
            'y' => round((float) ($pin['y'] ?? 0), 2),
        ], array_filter($this->pins ?? [], 'is_array')));
    }

    /**
     * The photo at its largest generated size; null until uploaded and processed.
     */
    public function photo(string $which): ?ImageData
    {
        $media = $this->getFirstMedia($which);

        if ($media === null) {
            return null;
        }

        $alt = (string) ($media->getCustomProperty('alt') ?: __("site.portfolio.reveal.{$which}_alt"));

        return ImageData::fromWidths($media, self::PORTFOLIO_WIDTHS, $alt);
    }

    /**
     * Identifies the photos, crop and alignment. Null until both photos exist.
     */
    public function alignmentFingerprint(): ?string
    {
        $finished = $this->getFirstMedia('finished');
        $behind = $this->getFirstMedia('behind');

        if ($finished === null || $behind === null) {
            return null;
        }

        return hash('sha256', (string) json_encode([
            $finished->uuid,
            $behind->uuid,
            $this->finishedFrame()->toArray(),
            $this->behindFrame()->toArray(),
        ]));
    }

    /**
     * The alignment fingerprint plus the pins: what a preview or publish covers.
     */
    public function contentFingerprint(): ?string
    {
        $alignment = $this->alignmentFingerprint();

        return $alignment === null ? null : hash('sha256', $alignment.json_encode($this->pinList()));
    }

    /**
     * Gates still to pass before publishing, as keys of self::GATES.
     *
     * @return list<string>
     */
    public function blockers(): array
    {
        $alignment = $this->alignmentFingerprint();

        if ($alignment === null) {
            return ['photos', 'processing', 'coverage', 'alignment', 'pins', 'preview'];
        }

        $finished = $this->photo('finished');
        $behind = $this->photo('behind');
        $blockers = [];

        if ($finished === null || $behind === null) {
            $blockers[] = 'processing';
        }

        if (! $this->framesCover($finished, $behind)) {
            $blockers[] = 'coverage';
        }

        if ($this->alignment_confirmed_for !== $alignment) {
            $blockers[] = 'alignment';
        }

        if ($this->pinsNeedChecking()) {
            $blockers[] = 'pins';
        }

        if ($this->previewed_for !== $this->contentFingerprint()) {
            $blockers[] = 'preview';
        }

        return $blockers;
    }

    public function canPublish(): bool
    {
        return $this->blockers() === [];
    }

    /** Shown on the site: published, unchanged since, and every gate still passes. */
    public function isLive(): bool
    {
        return $this->published_for !== null
            && $this->published_for === $this->contentFingerprint()
            && $this->canPublish();
    }

    /** Published once, but changed since: off the site until published again. */
    public function changedSincePublishing(): bool
    {
        return $this->published_for !== null && $this->published_for !== $this->contentFingerprint();
    }

    public function pinsNeedChecking(): bool
    {
        return $this->pinList() !== [] && $this->pins_checked_for !== $this->alignmentFingerprint();
    }

    /**
     * @param  array<string, mixed>  $finished
     * @param  array<string, mixed>  $behind
     */
    public function saveFrames(array $finished, array $behind): void
    {
        $this->update([
            'finished_frame' => RevealFrame::fromArray($finished)->withoutRotation()->toArray(),
            'behind_frame' => RevealFrame::fromArray($behind)->toArray(),
        ]);
    }

    /**
     * @throws ValidationException
     */
    public function confirmAlignment(): void
    {
        $alignment = $this->alignmentFingerprint();

        if ($alignment === null) {
            throw ValidationException::withMessages(['alignment' => __('admin.reveal.gates.photos')]);
        }

        if (! $this->framesCover($this->photo('finished'), $this->photo('behind'))) {
            throw ValidationException::withMessages(['alignment' => __('admin.reveal.gates.coverage')]);
        }

        $this->update(['alignment_confirmed_for' => $alignment]);
    }

    /**
     * Saving pins counts as checking them against the current alignment.
     *
     * @param  array<int, array<string, mixed>>  $pins
     *
     * @throws ValidationException
     */
    public function savePins(array $pins): void
    {
        if (count($pins) > self::MAX_PINS) {
            throw ValidationException::withMessages(['pins' => __('admin.reveal.too_many_pins', ['max' => self::MAX_PINS])]);
        }

        $clean = [];

        foreach (array_values($pins) as $index => $pin) {
            $text = trim((string) ($pin['text'] ?? ''));
            $x = $pin['x'] ?? null;
            $y = $pin['y'] ?? null;

            if ($text === '' || mb_strlen($text) > self::PIN_TEXT_MAX) {
                throw ValidationException::withMessages(["pins.{$index}.text" => __('admin.reveal.pin_text', ['max' => self::PIN_TEXT_MAX])]);
            }

            if (! is_numeric($x) || ! is_numeric($y) || $x < 0 || $x > 100 || $y < 0 || $y > 100) {
                throw ValidationException::withMessages(["pins.{$index}.x" => __('admin.reveal.pin_position')]);
            }

            $clean[] = ['text' => $text, 'x' => round((float) $x, 2), 'y' => round((float) $y, 2)];
        }

        $this->update([
            'pins' => $clean,
            'pins_checked_for' => $this->alignmentFingerprint(),
        ]);
    }

    /**
     * Records a preview, but only of the current content: a preview opened
     * before a later change does not count.
     */
    public function recordPreview(string $fingerprint): bool
    {
        if ($fingerprint !== $this->contentFingerprint()) {
            return false;
        }

        $this->update(['previewed_for' => $fingerprint]);

        return true;
    }

    /**
     * @throws ValidationException
     */
    public function publish(): void
    {
        $blockers = $this->blockers();

        if ($blockers !== []) {
            throw ValidationException::withMessages([
                'publish' => array_map(fn (string $gate): string => __("admin.reveal.gates.{$gate}"), $blockers),
            ]);
        }

        $this->update(['published_for' => $this->contentFingerprint(), 'published_at' => now()]);
    }

    public function unpublish(): void
    {
        $this->update(['published_for' => null, 'published_at' => null]);
    }

    private function framesCover(?ImageData $finished, ?ImageData $behind): bool
    {
        if ($finished === null || $behind === null || $finished->height === 0 || $behind->height === 0) {
            return false;
        }

        return $this->finishedFrame()->coversFrame($finished->width / $finished->height)
            && $this->behindFrame()->coversFrame($behind->width / $behind->height);
    }
}

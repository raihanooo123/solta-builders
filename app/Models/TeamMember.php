<?php

namespace App\Models;

use App\Models\Concerns\FlushesPublicCache;
use App\Models\Concerns\IsDemoContent;
use App\Models\Concerns\RecordsAdminActivity;
use Carbon\CarbonImmutable;
use Database\Factories\TeamMemberFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * @property int $id
 * @property string $name
 * @property string $role
 * @property string|null $bio
 * @property int|null $years_experience
 * @property list<string>|null $qualifications
 * @property CarbonImmutable|null $publish_consent_at
 * @property bool $is_published
 *
 * A real person on the team. Shown only when published AND the person has
 * agreed to appear (`publish_consent_at`). The photo must be of them; without
 * one the site shows their initials, never a stock image.
 */
#[Fillable([
    'name', 'role', 'bio', 'years_experience', 'qualifications', 'publish_consent_at',
    'is_published', 'sort_order', 'is_demo',
])]
class TeamMember extends Model implements HasMedia
{
    /** @use HasFactory<TeamMemberFactory> */
    use FlushesPublicCache, HasFactory, InteractsWithMedia, IsDemoContent, RecordsAdminActivity;

    public const string PHOTO = 'photo';

    /** Square renditions (portrait cards are at most ~320px wide). */
    public const array PHOTO_WIDTHS = [320, 640];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'qualifications' => 'array',
            'publish_consent_at' => 'datetime',
            'is_published' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // Never published without the person's consent.
        static::saving(function (self $member): void {
            if ($member->publish_consent_at === null) {
                $member->is_published = false;
            }
        });
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::PHOTO)->singleFile()->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        foreach (self::PHOTO_WIDTHS as $width) {
            $this->addMediaConversion("w{$width}")
                ->performOnCollections(self::PHOTO)
                ->fit(Fit::Crop, $width, $width)
                ->format('webp')
                ->quality(78);
        }
    }

    /**
     * @return BelongsToMany<Service, $this>
     */
    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class);
    }

    /**
     * Published, with consent recorded.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function visibleOnSite(Builder $query): void
    {
        $query->where('is_published', true)->whereNotNull('publish_consent_at')->orderBy('sort_order')->orderBy('id');
    }

    /** "SE" for "Sam Example". */
    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim($this->name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $letters = count($parts) > 1 ? [$parts[0], end($parts)] : $parts;

        return mb_strtoupper(implode('', array_map(fn (string $part): string => mb_substr($part, 0, 1), $letters)));
    }
}

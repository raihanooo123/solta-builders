<?php

namespace App\Models;

use App\Models\Concerns\FlushesPublicCache;
use App\Models\Concerns\HasPortfolioImages;
use App\Models\Concerns\IsDemoContent;
use Database\Factories\ProjectTimelineStepFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\MediaLibrary\HasMedia;

/**
 * @property int $id
 * @property string|null $stage_label
 * @property string $title
 * @property string|null $body
 * @property string|null $photo_alt
 *
 * One stage of a project's build ("Weeks 1–2: groundworks"), with an
 * optional photo. A photo is shown only with its alt text.
 */
#[Fillable(['project_id', 'stage_label', 'title', 'body', 'photo_alt', 'sort_order', 'is_demo'])]
class ProjectTimelineStep extends Model implements HasMedia
{
    /** @use HasFactory<ProjectTimelineStepFactory> */
    use FlushesPublicCache, HasFactory, HasPortfolioImages, IsDemoContent;

    public const string PHOTO = 'photo';

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::PHOTO)->singleFile()->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp', 'image/avif']);
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}

<?php

namespace App\Models;

use App\Models\Concerns\FlushesPublicCache;
use App\Models\Concerns\InteractsWithImageMedia;
use App\Models\Concerns\IsDemoContent;
use App\Models\Concerns\RecordsAdminActivity;
use Database\Factories\ProjectComparisonFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\MediaLibrary\HasMedia;

/**
 * A before/after image pair for a project.
 */
#[Fillable(['project_id', 'caption', 'sort_order', 'is_demo'])]
class ProjectComparison extends Model implements HasMedia
{
    /** @use HasFactory<ProjectComparisonFactory> */
    use FlushesPublicCache, HasFactory, InteractsWithImageMedia, IsDemoContent, RecordsAdminActivity;

    public function registerMediaCollections(): void
    {
        $images = ['image/jpeg', 'image/png', 'image/webp', 'image/avif'];

        $this->addMediaCollection('before')->singleFile()->acceptsMimeTypes($images);
        $this->addMediaCollection('after')->singleFile()->acceptsMimeTypes($images);
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}

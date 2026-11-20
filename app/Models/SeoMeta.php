<?php

namespace App\Models;

use App\Models\Concerns\FlushesPublicCache;
use App\Models\Concerns\RecordsAdminActivity;
use Database\Factories\SeoMetaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Per-record SEO overrides; anything left empty falls back to the record's own content.
 */
#[Table('seo_meta')]
#[Fillable(['seoable_type', 'seoable_id', 'meta_title', 'meta_description', 'canonical_url', 'og_title', 'og_description', 'noindex'])]
class SeoMeta extends Model
{
    /** @use HasFactory<SeoMetaFactory> */
    use FlushesPublicCache, HasFactory, RecordsAdminActivity;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'noindex' => 'boolean',
        ];
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function seoable(): MorphTo
    {
        return $this->morphTo();
    }
}

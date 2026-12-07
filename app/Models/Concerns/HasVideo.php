<?php

namespace App\Models\Concerns;

use Spatie\Image\Enums\Fit;

/**
 * One tap-to-play video: an uploaded MP4 (VIDEO, with optional WebVTT
 * captions) or a YouTube/Vimeo link (`video_url`), always with a poster
 * image, a title, and optionally a caption and transcript.
 *
 * @property string|null $video_url
 * @property string|null $video_title
 * @property string|null $video_caption
 * @property string|null $video_transcript
 */
trait HasVideo
{
    public const string VIDEO = 'video';

    public const string VIDEO_POSTER = 'video_poster';

    public const string VIDEO_CAPTIONS = 'video_captions';

    /** Poster widths (WebP). */
    public const array VIDEO_POSTER_WIDTHS = [480, 640, 960, 1280];

    protected function registerVideoCollections(): void
    {
        $this->addMediaCollection(self::VIDEO)->singleFile()->acceptsMimeTypes(['video/mp4']);
        $this->addMediaCollection(self::VIDEO_POSTER)->singleFile()
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp', 'image/avif']);
        $this->addMediaCollection(self::VIDEO_CAPTIONS)->singleFile()->acceptsMimeTypes(['text/vtt', 'text/plain']);
    }

    /**
     * Width-named poster renditions, for models whose own "w…" conversions
     * do not already cover every collection.
     */
    protected function registerVideoPosterConversions(): void
    {
        foreach (self::VIDEO_POSTER_WIDTHS as $width) {
            $this->addMediaConversion("w{$width}")
                ->performOnCollections(self::VIDEO_POSTER)
                ->fit(Fit::Max, $width, $width)
                ->format('webp')
                ->quality(75);
        }
    }

    public function hasVideo(): bool
    {
        return filled($this->video_title)
            && $this->getFirstMedia(self::VIDEO_POSTER) !== null
            && ($this->getFirstMedia(self::VIDEO) !== null || filled($this->video_url));
    }
}

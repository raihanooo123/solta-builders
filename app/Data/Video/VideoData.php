<?php

namespace App\Data\Video;

use App\Data\Home\ImageData;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A tap-to-play video. Only the poster loads with the page; `src` (the MP4
 * or the YouTube/Vimeo player) is loaded when the visitor taps play.
 */
#[TypeScript]
class VideoData extends Data
{
    /**
     * @param  array<int, string>  $transcript  paragraphs
     */
    public function __construct(
        public string $title,
        public ?string $caption,
        public ImageData $poster,
        /** file | youtube | vimeo */
        public string $kind,
        public string $src,
        /** WebVTT captions for an uploaded video. */
        public ?string $captionsUrl,
        public array $transcript,
        /** "Video: …" when the video is not our own work. */
        public ?string $credit,
        /** When the video is not our own work, says so. */
        public ?string $ownershipNotice,
        /** For YouTube/Vimeo: where the video plays from. */
        public ?string $providerNotice,
    ) {}
}

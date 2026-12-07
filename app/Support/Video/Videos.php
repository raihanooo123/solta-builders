<?php

namespace App\Support\Video;

use App\Data\Home\ImageData;
use App\Data\Video\VideoData;
use App\Models\Project;
use App\Models\Service;
use App\Support\OwnershipWording;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Builds a project's or service's video for its page, and its VideoObject.
 * A service video that is not our own work is credited, carries a notice,
 * and is left out if its title or caption claims it as ours.
 */
final class Videos
{
    public const string POSTER_SIZES = '(min-width: 1024px) 66vw, 100vw';

    public const string POSTER_PHONE_SIZES = '100vw';

    public static function for(Project|Service $owner): ?VideoData
    {
        if (! $owner->hasVideo()) {
            return null;
        }

        $ownWork = ! $owner instanceof Service || $owner->video_is_own_work;

        if (! $ownWork && (blank($owner->video_credit)
            || OwnershipWording::claimsOwnership($owner->video_title)
            || OwnershipWording::claimsOwnership($owner->video_caption))) {
            return null;
        }

        /** @var Media $posterMedia */
        $posterMedia = $owner->getFirstMedia($owner::VIDEO_POSTER);
        $poster = ImageData::fromWidths($posterMedia, $owner::VIDEO_POSTER_WIDTHS, '')?->withSlots(self::POSTER_SIZES, self::POSTER_PHONE_SIZES);

        if ($poster === null) {
            return null; // renditions not generated yet
        }

        $file = $owner->getFirstMedia($owner::VIDEO);
        $embed = $file === null ? VideoEmbed::parse($owner->video_url) : null;

        if ($file === null && $embed === null) {
            return null;
        }

        $captions = $file !== null ? $owner->getFirstMedia($owner::VIDEO_CAPTIONS) : null;

        return new VideoData(
            title: (string) $owner->video_title,
            caption: $owner->video_caption ?: null,
            poster: $poster,
            kind: $file !== null ? 'file' : $embed->provider,
            src: $file !== null ? $file->getUrl() : $embed->playerUrl(),
            captionsUrl: $captions?->getUrl(),
            transcript: array_values(array_filter(array_map('trim', preg_split('/\R{2,}/', (string) $owner->video_transcript) ?: []), 'filled')),
            credit: $ownWork ? null : (string) __('site.video.credit', ['credit' => (string) $owner->video_credit]),
            ownershipNotice: $ownWork ? null : (string) __('site.video.not_our_work'),
            providerNotice: $embed !== null ? (string) __('site.video.provider_notice.'.$embed->provider) : null,
        );
    }

    /**
     * VideoObject structured data for a video shown on the page.
     *
     * @return array<string, mixed>
     */
    public static function structuredData(Project|Service $owner, VideoData $video): array
    {
        $file = $owner->getFirstMedia($owner::VIDEO);
        $embed = $file === null ? VideoEmbed::parse($owner->video_url) : null;
        $siteUrl = rtrim((string) config('app.url'), '/');
        $absolute = fn (string $url): string => str_starts_with($url, 'http') ? $url : $siteUrl.$url;

        return array_filter([
            '@type' => 'VideoObject',
            'name' => $video->title,
            'description' => $video->caption ?: $video->title,
            'thumbnailUrl' => $absolute($video->poster->src),
            'uploadDate' => ($file !== null ? $file->created_at : $owner->updated_at)?->toIso8601String(),
            'contentUrl' => $file !== null ? $absolute($file->getUrl()) : null,
            'embedUrl' => $embed?->embedUrl(),
            'transcript' => $video->transcript === [] ? null : implode("\n\n", $video->transcript),
        ], fn (mixed $value): bool => $value !== null);
    }
}

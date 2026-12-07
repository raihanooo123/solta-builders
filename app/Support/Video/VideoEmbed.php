<?php

namespace App\Support\Video;

/**
 * A YouTube or Vimeo link, recognised from the usual address forms. Videos
 * play from youtube-nocookie.com (YouTube's privacy-enhanced mode) or with
 * Vimeo's do-not-track flag, and only after the visitor taps play.
 */
final readonly class VideoEmbed
{
    public const string YOUTUBE = 'youtube';

    public const string VIMEO = 'vimeo';

    private function __construct(public string $provider, public string $id) {}

    public static function parse(?string $url): ?self
    {
        $url = trim((string) $url);

        if (preg_match('~^https?://(?:www\.|m\.)?(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/)|youtu\.be/|youtube-nocookie\.com/embed/)([A-Za-z0-9_-]{11})(?:[?&#/].*)?$~', $url, $match) === 1) {
            return new self(self::YOUTUBE, $match[1]);
        }

        if (preg_match('~^https?://(?:www\.)?(?:vimeo\.com/|player\.vimeo\.com/video/)(\d{6,12})(?:[?#/].*)?$~', $url, $match) === 1) {
            return new self(self::VIMEO, $match[1]);
        }

        return null;
    }

    /** The player address, set to start playing (it is only loaded on tap). */
    public function playerUrl(): string
    {
        return $this->provider === self::YOUTUBE
            ? "https://www.youtube-nocookie.com/embed/{$this->id}?autoplay=1&rel=0"
            : "https://player.vimeo.com/video/{$this->id}?autoplay=1&dnt=1";
    }

    /** For structured data (no autoplay). */
    public function embedUrl(): string
    {
        return $this->provider === self::YOUTUBE
            ? "https://www.youtube-nocookie.com/embed/{$this->id}"
            : "https://player.vimeo.com/video/{$this->id}";
    }
}

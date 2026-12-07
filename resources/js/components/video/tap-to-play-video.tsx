import { Info, Play } from 'lucide-react';
import { useState } from 'react';
import { ResponsiveImage } from '@/components/site/responsive-image';
import type { VideoData } from '@/generated/types';
import { useTranslations } from '@/lib/i18n';

/**
 * A 16:9 poster with a play button. Nothing but the poster loads with the
 * page: the MP4 (with captions) or the YouTube/Vimeo player is added when
 * the button is pressed, and focus moves to the player. The transcript is
 * in a native <details>, so it works from the keyboard and prints.
 */
export function TapToPlayVideo({ video }: { video: VideoData }) {
    const t = useTranslations();
    const [playing, setPlaying] = useState(false);
    // The player replaces the button, so focus moves to it.
    const focusPlayer = (element: HTMLElement | null) => element?.focus();

    return (
        <figure className="flex flex-col gap-3">
            <div className="relative aspect-video overflow-hidden rounded-sm bg-charcoal-950">
                {playing ? (
                    video.kind === 'file' ? (
                        <video
                            ref={focusPlayer}
                            src={video.src}
                            controls
                            autoPlay
                            playsInline
                            preload="metadata"
                            className="size-full"
                            aria-label={video.title}
                        >
                            {video.captionsUrl && (
                                <track
                                    kind="captions"
                                    src={video.captionsUrl}
                                    srcLang="en"
                                    label={t('site.video.captions')}
                                    default
                                />
                            )}
                        </video>
                    ) : (
                        <iframe
                            ref={focusPlayer}
                            src={video.src}
                            title={video.title}
                            allow="autoplay; encrypted-media; fullscreen; picture-in-picture"
                            allowFullScreen
                            referrerPolicy="strict-origin-when-cross-origin"
                            className="size-full border-0"
                        />
                    )
                ) : (
                    <button
                        type="button"
                        onClick={() => setPlaying(true)}
                        className="group absolute inset-0 size-full cursor-pointer focus-visible:outline-3 focus-visible:-outline-offset-3 focus-visible:outline-ring"
                        aria-label={t('site.video.play', {
                            title: video.title,
                        })}
                        data-testid="video-play"
                    >
                        <ResponsiveImage
                            image={video.poster}
                            alt=""
                            className="size-full object-cover"
                        />
                        <span
                            aria-hidden
                            className="absolute top-1/2 left-1/2 flex size-18 -translate-1/2 items-center justify-center rounded-full bg-gold-500 text-charcoal-950 shadow-lg transition-transform duration-150 group-hover:scale-105 motion-reduce:transition-none"
                        >
                            <Play className="ml-1 size-8 fill-current" />
                        </span>
                    </button>
                )}
            </div>
            <figcaption className="flex flex-col gap-1 text-sm text-muted-foreground">
                <span className="font-semibold text-heading">
                    {video.title}
                </span>
                {video.caption && <span>{video.caption}</span>}
                {video.credit && <span>{video.credit}</span>}
                {video.ownershipNotice && (
                    <span className="flex gap-2">
                        <Info aria-hidden className="mt-0.5 size-4 shrink-0" />
                        {video.ownershipNotice}
                    </span>
                )}
                {video.providerNotice && !playing && (
                    <span>{video.providerNotice}</span>
                )}
            </figcaption>
            {video.transcript.length > 0 && (
                <details className="rounded-sm border bg-white p-4">
                    <summary className="flex min-h-11 cursor-pointer items-center font-semibold text-heading">
                        {t('site.video.transcript')}
                    </summary>
                    <div className="mt-2 flex max-w-[65ch] flex-col gap-3">
                        {video.transcript.map((paragraph, index) => (
                            <p key={index}>{paragraph}</p>
                        ))}
                    </div>
                </details>
            )}
        </figure>
    );
}

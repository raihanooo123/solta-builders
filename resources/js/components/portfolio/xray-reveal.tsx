import { ScanEye } from 'lucide-react';
import { useId, useState } from 'react';
import { ResponsiveImage } from '@/components/site/responsive-image';
import { Button } from '@/components/ui/button';
import type { ImageData, RevealData, RevealFrameData } from '@/generated/types';
import { useTranslations } from '@/lib/i18n';
import { drawnWidthFactor, framedImageStyle } from '@/lib/reveal-frame';
import { cn } from '@/lib/utils';

/** Frame width on the page: two thirds of the content from 1024px. */
const FRAME_SIZES = { wide: 60, narrow: 100 };

/**
 * X-ray Reveal: one button crossfades between the finished photo and the
 * aligned behind-the-finish photo, with up to three pinned labels. Both
 * photos sit in a fixed 4:3 frame using the crop and alignment set in the
 * admin, and pins are percentages of that frame, so everything stays lined
 * up at any width. Only the visible photo is exposed to screen readers; a
 * polite live region announces each switch; reduced motion skips the fade.
 */
export function XrayReveal({ reveal }: { reveal: RevealData }) {
    const t = useTranslations();
    const frameId = useId();
    const [revealed, setRevealed] = useState(false);
    const [announcement, setAnnouncement] = useState('');
    const fade =
        'transition-[opacity,visibility] duration-500 ease-[var(--ease-site)] motion-reduce:transition-none';

    const toggle = () => {
        const next = !revealed;
        setRevealed(next);
        setAnnouncement(
            t(
                next
                    ? 'site.portfolio.reveal.shown'
                    : 'site.portfolio.reveal.hidden',
            ),
        );
    };

    return (
        <div className="flex flex-col gap-4">
            <figure
                id={frameId}
                className="relative aspect-[4/3] overflow-hidden rounded-sm bg-charcoal-100"
            >
                <FramedPhoto
                    image={reveal.finished}
                    frame={reveal.finishedFrame}
                    hidden={revealed}
                />
                <FramedPhoto
                    image={reveal.behind}
                    frame={reveal.behindFrame}
                    hidden={!revealed}
                    className={cn(
                        fade,
                        revealed
                            ? 'visible opacity-100'
                            : 'invisible opacity-0',
                    )}
                />
                {reveal.pins.length > 0 && (
                    <ul
                        aria-label={t('site.portfolio.reveal.details')}
                        className={cn(
                            'absolute inset-0',
                            fade,
                            revealed
                                ? 'visible opacity-100'
                                : 'invisible opacity-0',
                        )}
                    >
                        {reveal.pins.slice(0, 3).map((pin) => {
                            const onLeft = pin.x > 55;

                            return (
                                <li
                                    key={`${pin.x}-${pin.y}-${pin.text}`}
                                    className={cn(
                                        'absolute flex items-center gap-1.5',
                                        onLeft
                                            ? 'translate-x-1.5 -translate-y-1/2 flex-row-reverse'
                                            : '-translate-x-1.5 -translate-y-1/2',
                                    )}
                                    style={
                                        onLeft
                                            ? {
                                                  right: `${100 - pin.x}%`,
                                                  top: `${pin.y}%`,
                                              }
                                            : {
                                                  left: `${pin.x}%`,
                                                  top: `${pin.y}%`,
                                              }
                                    }
                                >
                                    <span
                                        aria-hidden
                                        className="size-3 shrink-0 rounded-full border-2 border-white bg-gold-300 shadow"
                                    />
                                    <span className="max-w-[11rem] rounded-sm bg-charcoal-950/85 px-2 py-1 text-xs leading-tight font-semibold text-white sm:text-sm">
                                        {pin.text}
                                    </span>
                                </li>
                            );
                        })}
                    </ul>
                )}
            </figure>

            <div>
                <Button
                    type="button"
                    variant="secondary"
                    aria-controls={frameId}
                    onClick={toggle}
                >
                    <ScanEye aria-hidden />
                    {t(
                        revealed
                            ? 'site.portfolio.reveal.hide'
                            : 'site.portfolio.reveal.show',
                    )}
                </Button>
                <p aria-live="polite" className="sr-only">
                    {announcement}
                </p>
            </div>
        </div>
    );
}

function FramedPhoto({
    image,
    frame,
    hidden,
    className,
}: {
    image: ImageData;
    frame: RevealFrameData;
    hidden: boolean;
    className?: string;
}) {
    const aspect = image.height > 0 ? image.width / image.height : 4 / 3;
    const factor = drawnWidthFactor(frame, aspect);
    const sizes = `(min-width: 1024px) ${Math.round(FRAME_SIZES.wide * factor)}vw, ${Math.round(FRAME_SIZES.narrow * factor)}vw`;

    return (
        <ResponsiveImage
            image={image}
            sizes={sizes}
            aria-hidden={hidden}
            className={cn('object-fill', className)}
            style={framedImageStyle(frame, aspect)}
        />
    );
}

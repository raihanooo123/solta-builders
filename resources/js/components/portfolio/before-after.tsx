import { useId, useState } from 'react';
import { ResponsiveImage } from '@/components/site/responsive-image';
import type { ComparisonData } from '@/generated/types';
import { useTranslations } from '@/lib/i18n';

/**
 * Before/after slider. The handle is a native range input: arrow keys,
 * Page Up/Down, Home/End and touch all work, and screen readers hear the
 * percentage. Fixed 4:3 frame, so no layout shift.
 */
export function BeforeAfter({ pair }: { pair: ComparisonData }) {
    const t = useTranslations();
    const id = useId();
    const [position, setPosition] = useState(50);

    return (
        <figure className="flex flex-col gap-3">
            <div className="relative aspect-[4/3] overflow-hidden rounded-sm bg-emerald-900 select-none">
                <ResponsiveImage
                    image={pair.before}
                    sizes="(min-width: 1024px) 50vw, 100vw"
                    className="absolute inset-0 size-full object-cover"
                />
                <div
                    className="absolute inset-0"
                    style={{ clipPath: `inset(0 0 0 ${position}%)` }}
                >
                    <ResponsiveImage
                        image={pair.after}
                        sizes="(min-width: 1024px) 50vw, 100vw"
                        className="absolute inset-0 size-full object-cover"
                    />
                </div>
                <span className="absolute top-3 left-3 rounded-sm bg-charcoal-950/80 px-2 py-1 text-xs font-semibold tracking-[0.08em] text-white uppercase">
                    {t('site.portfolio.before')}
                </span>
                <span className="absolute top-3 right-3 rounded-sm bg-charcoal-950/80 px-2 py-1 text-xs font-semibold tracking-[0.08em] text-white uppercase">
                    {t('site.portfolio.after')}
                </span>
                {/* Gold handle (decorative); the input below does the work. */}
                <span
                    aria-hidden
                    className="pointer-events-none absolute inset-y-0 w-0.5 -translate-x-1/2 bg-gold-300"
                    style={{ left: `${position}%` }}
                >
                    <span className="absolute top-1/2 left-1/2 flex size-11 -translate-1/2 items-center justify-center rounded-full border-2 border-gold-300 bg-charcoal-950/80 text-gold-200 shadow-lg">
                        ⟷
                    </span>
                </span>
                <input
                    id={id}
                    type="range"
                    min={0}
                    max={100}
                    step={1}
                    value={position}
                    onChange={(event) =>
                        setPosition(Number(event.target.value))
                    }
                    aria-label={t('site.portfolio.compare_label')}
                    aria-valuetext={t('site.portfolio.compare_value', {
                        percent: 100 - position,
                    })}
                    className="peer absolute inset-0 size-full cursor-ew-resize appearance-none bg-transparent opacity-0"
                />
                <span
                    aria-hidden
                    className="pointer-events-none absolute inset-0 ring-gold-300 ring-offset-2 peer-focus-visible:ring-3"
                />
            </div>
            {pair.caption && (
                <figcaption className="text-sm text-muted-foreground">
                    {pair.caption}
                </figcaption>
            )}
        </figure>
    );
}

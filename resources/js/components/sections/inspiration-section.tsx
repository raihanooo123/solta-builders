import { ChevronLeft, ChevronRight, Info } from 'lucide-react';
import { useId, useRef } from 'react';
import { ResponsiveImage } from '@/components/site/responsive-image';
import { Section } from '@/components/site/section';
import { SectionHeader } from '@/components/site/section-header';
import { Button } from '@/components/ui/button';
import type { InspirationSectionData } from '@/generated/types';
import { useTranslations } from '@/lib/i18n';

/**
 * "Ideas & inspiration": a horizontal scroll-snap strip (touch, trackpad,
 * the arrow buttons, or the keyboard once the strip has focus). The notice
 * always says these are not our projects.
 */
export function InspirationSection({
    section,
}: {
    section: InspirationSectionData;
}) {
    const t = useTranslations();
    const id = useId();
    const strip = useRef<HTMLUListElement>(null);

    const scroll = (direction: 1 | -1) => {
        const list = strip.current;

        if (!list) {
            return;
        }

        const reduced = window.matchMedia(
            '(prefers-reduced-motion: reduce)',
        ).matches;
        list.scrollBy({
            left: direction * list.clientWidth * 0.8,
            behavior: reduced ? 'auto' : 'smooth',
        });
    };

    return (
        <Section tone="sunken" aria-labelledby={`${id}-heading`}>
            <div className="flex flex-wrap items-end justify-between gap-6">
                <SectionHeader
                    id={`${id}-heading`}
                    eyebrow={section.eyebrow}
                    title={section.heading}
                    intro={section.intro}
                />
                <div className="flex gap-2">
                    <Button
                        variant="outline"
                        size="icon"
                        onClick={() => scroll(-1)}
                        aria-label={t('site.inspiration.previous')}
                        aria-controls={`${id}-strip`}
                    >
                        <ChevronLeft aria-hidden />
                    </Button>
                    <Button
                        variant="outline"
                        size="icon"
                        onClick={() => scroll(1)}
                        aria-label={t('site.inspiration.next')}
                        aria-controls={`${id}-strip`}
                    >
                        <ChevronRight aria-hidden />
                    </Button>
                </div>
            </div>
            <p className="mt-4 flex gap-2 text-sm text-muted-foreground">
                <Info aria-hidden className="mt-0.5 size-4 shrink-0" />
                {section.notice}
            </p>
            <ul
                id={`${id}-strip`}
                ref={strip}
                tabIndex={0}
                aria-labelledby={`${id}-heading`}
                className="-mx-4 mt-8 flex snap-x snap-mandatory gap-4 overflow-x-auto scroll-smooth px-4 pb-4 motion-reduce:scroll-auto sm:mx-0 sm:px-0"
            >
                {section.images.map((item) => (
                    <li
                        key={item.image.src}
                        className="w-[80%] shrink-0 snap-start sm:w-[45%] lg:w-[31%]"
                    >
                        <figure className="flex flex-col gap-2">
                            <div className="aspect-[4/3] overflow-hidden rounded-sm bg-emerald-900">
                                <ResponsiveImage
                                    image={item.image}
                                    sizes="(min-width: 1024px) 31vw, (min-width: 640px) 45vw, 80vw"
                                    className="size-full object-cover"
                                />
                            </div>
                            <figcaption className="text-sm">
                                {item.caption && (
                                    <span className="block text-foreground">
                                        {item.caption}
                                    </span>
                                )}
                                {item.credit && (
                                    <span className="block text-muted-foreground">
                                        {t('site.inspiration.credit', {
                                            credit: item.credit,
                                        })}
                                    </span>
                                )}
                            </figcaption>
                        </figure>
                    </li>
                ))}
            </ul>
        </Section>
    );
}

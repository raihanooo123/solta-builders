import { usePage } from '@inertiajs/react';
import type { BrandData, LogoImageData } from '@/generated/types';
import { cn } from '@/lib/utils';
import { isDarkTone, useTone } from './tone';

type LogoProps = {
    variant?: 'stacked' | 'horizontal' | 'mark';
    /** Rendered height in px; width follows the image's aspect ratio. */
    height?: number;
    /** Override the brand from shared props (used by the design preview). */
    brand?: BrandData;
    className?: string;
    /**
     * Height classes for a responsive size (e.g. "h-12 lg:h-14"). `height` then
     * only sets the intrinsic size attributes, so pass the largest height used.
     */
    imgClassName?: string;
    /** "lazy" for logos below the fold (e.g. the footer), so they aren't preloaded. */
    loading?: 'eager' | 'lazy';
};

/**
 * The company logo, from CompanySettings media (shared as `brand`).
 * Horizontal and mark fall back to the stacked logo until uploaded. A logo on a
 * solid background is shown via its generated versions: transparent on light
 * tones, light-coloured on dark tones (white panel only if those are missing).
 */
export function Logo({
    variant = 'stacked',
    height = 48,
    brand,
    className,
    imgClassName,
    loading = 'eager',
}: LogoProps) {
    const shared = usePage().props.brand;
    const data = brand ?? shared;
    const tone = useTone();
    const image: LogoImageData | null | undefined = data?.[variant];
    const name = data?.name ?? '';

    if (!image) {
        return (
            <span
                className={cn(
                    'font-heading text-2xl font-bold tracking-[0.04em] text-heading uppercase',
                    className,
                )}
            >
                {name}
            </span>
        );
    }

    const width =
        image.height > 0
            ? Math.round((image.width / image.height) * height)
            : undefined;
    const onDark = isDarkTone(tone);
    // On emerald/charcoal: the light version if there is one, otherwise a white panel.
    const useDarkVersion = onDark && !!image.darkSrc;
    const needsPanel = onDark && !useDarkVersion && image.hasOpaqueBackground;

    const img = (
        <img
            src={useDarkVersion ? (image.darkSrc ?? image.src) : image.src}
            srcSet={
                useDarkVersion ? (image.darkSrcset ?? undefined) : image.srcset
            }
            sizes={width ? `${width}px` : undefined}
            width={width}
            height={height}
            alt={name}
            decoding="async"
            loading={loading}
            className={cn('block w-auto', imgClassName ?? 'h-full')}
            style={imgClassName ? undefined : { height }}
        />
    );

    if (needsPanel) {
        return (
            <span
                className={cn(
                    'inline-block rounded-sm bg-white p-2',
                    className,
                )}
            >
                {img}
            </span>
        );
    }

    return <span className={cn('inline-block', className)}>{img}</span>;
}

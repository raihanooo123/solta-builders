import type { ComponentProps } from 'react';
import { cn } from '@/lib/utils';

export type ImageSource = {
    src: string;
    srcset?: string | null;
    width: number;
    height: number;
    alt?: string | null;
    /** Slot sizes from the server; wins over the `sizes` prop. */
    sizes?: string | null;
    /** Candidates up to 640px, offered to phones only via <picture>. */
    phoneSrcset?: string | null;
    phoneSizes?: string | null;
};

type ResponsiveImageProps = Omit<
    ComponentProps<'img'>,
    'src' | 'srcSet' | 'width' | 'height'
> & {
    image: ImageSource;
    /** Layout width hint for the browser, e.g. "(min-width: 1024px) 50vw, 100vw". */
    sizes?: string;
    /** Set on the single largest above-the-fold image (the LCP element) only. */
    priority?: boolean;
};

/**
 * Image with srcset, intrinsic size (prevents layout shift) and lazy loading.
 * `alt` defaults to the image's stored alt text; pass alt="" for decorative images.
 */
export function ResponsiveImage({
    image,
    sizes = '100vw',
    priority = false,
    alt,
    className,
    ...props
}: ResponsiveImageProps) {
    const img = (
        <img
            src={image.src}
            srcSet={image.srcset || undefined}
            sizes={image.srcset ? (image.sizes ?? sizes) : undefined}
            width={image.width || undefined}
            height={image.height || undefined}
            alt={alt ?? image.alt ?? ''}
            loading={priority ? 'eager' : 'lazy'}
            fetchPriority={priority ? 'high' : 'auto'}
            decoding={priority ? 'sync' : 'async'}
            className={cn('h-auto max-w-full', className)}
            {...props}
        />
    );

    // Phones can only choose from the small files (see ImageData::withSlots).
    if (image.phoneSrcset && image.phoneSizes) {
        return (
            <picture>
                <source
                    media="(max-width: 639px)"
                    srcSet={image.phoneSrcset}
                    sizes={image.phoneSizes}
                />
                {img}
            </picture>
        );
    }

    return img;
}

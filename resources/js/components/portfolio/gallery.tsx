import { Suspense, lazy, useState } from 'react';
import { ResponsiveImage } from '@/components/site/responsive-image';
import type { GalleryImageData } from '@/generated/types';
import { useTranslations } from '@/lib/i18n';

// Loaded on first open only, so the library costs nothing until it is used.
const GalleryLightbox = lazy(() => import('./lightbox'));

/**
 * Project photos: a grid of fixed-ratio thumbnails (lazy, no layout shift);
 * each opens the lightbox at that photo.
 */
export function Gallery({ images }: { images: GalleryImageData[] }) {
    const t = useTranslations();
    const [open, setOpen] = useState<number | null>(null);
    const [loaded, setLoaded] = useState(false);

    return (
        <>
            <ul className="grid grid-cols-2 gap-3 md:grid-cols-3">
                {images.map((image, index) => (
                    <li key={image.full}>
                        <button
                            type="button"
                            onClick={() => {
                                setLoaded(true);
                                setOpen(index);
                            }}
                            className="group block aspect-[4/3] w-full overflow-hidden rounded-sm bg-emerald-900 outline-offset-4"
                            aria-label={t('site.portfolio.open_photo', {
                                number: index + 1,
                                total: images.length,
                            })}
                        >
                            <ResponsiveImage
                                image={image.thumb}
                                sizes="(min-width: 768px) 33vw, 50vw"
                                className="size-full object-cover transition-transform duration-500 group-hover:scale-[1.03] motion-reduce:transition-none"
                            />
                        </button>
                    </li>
                ))}
            </ul>
            {loaded && open !== null && (
                <Suspense fallback={null}>
                    <GalleryLightbox
                        images={images}
                        index={open}
                        onClose={() => setOpen(null)}
                    />
                </Suspense>
            )}
        </>
    );
}

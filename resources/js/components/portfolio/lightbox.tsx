import Lightbox from 'yet-another-react-lightbox';
import Captions from 'yet-another-react-lightbox/plugins/captions';
import Counter from 'yet-another-react-lightbox/plugins/counter';
import 'yet-another-react-lightbox/styles.css';
import 'yet-another-react-lightbox/plugins/captions.css';
import 'yet-another-react-lightbox/plugins/counter.css';
import type { GalleryImageData } from '@/generated/types';
import { useTranslations } from '@/lib/i18n';

/**
 * yet-another-react-lightbox (loaded only on first open, see Gallery): an
 * aria-modal dialog that makes the rest of the page inert, returns focus on
 * close, supports Escape and arrow keys, swipe, and reduced motion.
 */
export default function GalleryLightbox({
    images,
    index,
    onClose,
}: {
    images: GalleryImageData[];
    index: number;
    onClose: () => void;
}) {
    const t = useTranslations();
    const labels = Object.fromEntries(
        [
            'Previous',
            'Next',
            'Close',
            'Lightbox',
            'Photo gallery',
            'Carousel',
            'Slide',
        ].map((key) => [key, t(`site.lightbox.${key}`)]),
    );

    return (
        <Lightbox
            open
            index={index}
            close={onClose}
            plugins={[Captions, Counter]}
            labels={{
                ...labels,
                '{index} of {total}': t('site.lightbox.counter'),
            }}
            controller={{ closeOnBackdropClick: true }}
            carousel={{ finite: images.length < 3 }}
            captions={{ descriptionTextAlign: 'center' }}
            slides={images.map((image) => ({
                src: image.full,
                width: image.width,
                height: image.height,
                alt: image.alt,
                description: image.caption ?? undefined,
            }))}
        />
    );
}

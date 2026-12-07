import { router } from '@inertiajs/react';
import { useId } from 'react';
import { fieldClasses } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { FilterOptionData, ReviewWallData } from '@/generated/types';
import { useTranslations } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { index as reviewsIndex } from '@/routes/reviews';

type DocumentWithTransitions = Document & {
    startViewTransition?: (update: () => void) => unknown;
};

type Filters = {
    service: string | null;
    rating: string | null;
    source: string | null;
};

/**
 * Service, rating and source filters, kept in the URL (?service=…&rating=…
 * &source=…). Changing one starts again at page 1. The list cross-fades
 * where supported and motion is allowed.
 */
export function ReviewFilters({ wall }: { wall: ReviewWallData }) {
    const t = useTranslations();
    const id = useId();
    const current: Filters = {
        service: wall.service,
        rating: wall.rating,
        source: wall.source,
    };

    const apply = (changes: Partial<Filters>) => {
        const query = Object.fromEntries(
            Object.entries({ ...current, ...changes }).filter(
                ([, value]) => value,
            ),
        ) as Record<string, string>;
        const visit = () =>
            router.get(reviewsIndex().url, query, {
                only: ['wall'],
                preserveScroll: true,
                preserveState: true,
                replace: true,
            });
        const doc = document as DocumentWithTransitions;
        const reduced = window.matchMedia(
            '(prefers-reduced-motion: reduce)',
        ).matches;

        if (doc.startViewTransition && !reduced) {
            doc.startViewTransition(visit);
        } else {
            visit();
        }
    };

    const filtered = wall.service || wall.rating || wall.source;

    const filter = (
        key: keyof Filters,
        label: string,
        allLabel: string,
        options: FilterOptionData[],
    ) =>
        options.length > 1 && (
            <div className="flex flex-col gap-1.5">
                <Label htmlFor={`${id}-${key}`}>{label}</Label>
                <select
                    id={`${id}-${key}`}
                    className={cn(fieldClasses, 'h-11 min-w-44')}
                    value={current[key] ?? ''}
                    onChange={(event) =>
                        apply({ [key]: event.target.value || null })
                    }
                >
                    <option value="">{allLabel}</option>
                    {options.map((option) => (
                        <option key={option.value} value={option.value}>
                            {option.label}
                        </option>
                    ))}
                </select>
            </div>
        );

    return (
        <div
            className="flex flex-wrap items-end gap-4"
            role="search"
            aria-label={t('site.reviews.filters')}
        >
            {filter(
                'service',
                t('site.reviews.filter_service'),
                t('site.reviews.all_services'),
                wall.services,
            )}
            {filter(
                'rating',
                t('site.reviews.filter_rating'),
                t('site.reviews.all_ratings'),
                wall.ratings,
            )}
            {filter(
                'source',
                t('site.reviews.filter_source'),
                t('site.reviews.all_sources'),
                wall.sources,
            )}
            {filtered && (
                <button
                    type="button"
                    onClick={() =>
                        apply({ service: null, rating: null, source: null })
                    }
                    className="inline-flex min-h-11 items-center rounded-sm px-2 text-link underline underline-offset-4"
                >
                    {t('site.reviews.clear')}
                </button>
            )}
        </div>
    );
}

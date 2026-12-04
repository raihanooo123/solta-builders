import { router } from '@inertiajs/react';
import { useId } from 'react';
import { fieldClasses } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { PortfolioData } from '@/generated/types';
import { useTranslations } from '@/lib/i18n';
import { cn } from '@/lib/utils';

type DocumentWithTransitions = Document & {
    startViewTransition?: (update: () => void) => unknown;
};

/**
 * Service and area filters, kept in the URL (?service=…&area=…). The grid
 * cross-fades with the View Transitions API where supported and motion is
 * allowed; otherwise it simply updates.
 */
export function PortfolioFilters({ portfolio }: { portfolio: PortfolioData }) {
    const t = useTranslations();
    const id = useId();

    const apply = (changes: {
        service?: string | null;
        area?: string | null;
    }) => {
        const params = {
            service: 'service' in changes ? changes.service : portfolio.service,
            area: 'area' in changes ? changes.area : portfolio.area,
        };
        const query = Object.fromEntries(
            Object.entries(params).filter(([, value]) => value),
        ) as Record<string, string>;
        const visit = () =>
            router.get('/projects', query, {
                only: ['portfolio'],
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

    const select = cn(fieldClasses, 'h-11 min-w-48');
    const filtered = portfolio.service || portfolio.area;

    return (
        <div
            className="flex flex-wrap items-end gap-4"
            role="search"
            aria-label={t('site.portfolio.heading')}
        >
            {portfolio.services.length > 1 && (
                <div className="flex flex-col gap-1.5">
                    <Label htmlFor={`${id}-service`}>
                        {t('site.portfolio.filter_service')}
                    </Label>
                    <select
                        id={`${id}-service`}
                        className={select}
                        value={portfolio.service ?? ''}
                        onChange={(event) =>
                            apply({ service: event.target.value || null })
                        }
                    >
                        <option value="">
                            {t('site.portfolio.all_services')}
                        </option>
                        {portfolio.services.map((option) => (
                            <option key={option.value} value={option.value}>
                                {option.label}
                            </option>
                        ))}
                    </select>
                </div>
            )}
            {portfolio.areas.length > 1 && (
                <div className="flex flex-col gap-1.5">
                    <Label htmlFor={`${id}-area`}>
                        {t('site.portfolio.filter_area')}
                    </Label>
                    <select
                        id={`${id}-area`}
                        className={select}
                        value={portfolio.area ?? ''}
                        onChange={(event) =>
                            apply({ area: event.target.value || null })
                        }
                    >
                        <option value="">
                            {t('site.portfolio.all_areas')}
                        </option>
                        {portfolio.areas.map((option) => (
                            <option key={option.value} value={option.value}>
                                {option.label}
                            </option>
                        ))}
                    </select>
                </div>
            )}
            {filtered && (
                <button
                    type="button"
                    onClick={() => apply({ service: null, area: null })}
                    className="inline-flex min-h-11 items-center rounded-sm px-2 text-link underline underline-offset-4"
                >
                    {t('site.portfolio.clear')}
                </button>
            )}
        </div>
    );
}

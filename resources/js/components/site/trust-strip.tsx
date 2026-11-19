import { BadgeCheck, MapPin, ShieldCheck } from 'lucide-react';
import type { TrustSummaryData } from '@/generated/types';
import { useTranslations } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { StarRating } from './star-rating';

type TrustStripProps = {
    summary: TrustSummaryData;
    /** `compact`: one line under a hero. `full`: wraps, shows accreditation detail. */
    variant?: 'compact' | 'full';
    className?: string;
};

/**
 * Trust signals from real records only. Any item without data is left out,
 * so nothing is ever implied that the company does not hold.
 */
export function TrustStrip({
    summary,
    variant = 'compact',
    className,
}: TrustStripProps) {
    const t = useTranslations();
    const items: { key: string; content: React.ReactNode }[] = [];

    if (summary.averageRating !== null && summary.reviewCount > 0) {
        items.push({
            key: 'rating',
            content: (
                <span className="flex items-center gap-2">
                    <StarRating value={summary.averageRating} size="sm" />
                    <span>
                        <strong className="font-semibold text-heading">
                            {summary.averageRating.toFixed(1)}
                        </strong>{' '}
                        {t(
                            summary.reviewCount === 1
                                ? 'site.trust.reviews_one'
                                : 'site.trust.reviews_many',
                            { count: summary.reviewCount },
                        )}
                    </span>
                </span>
            ),
        });
    }

    for (const policy of summary.insurance) {
        items.push({
            key: `insurance-${policy.label}`,
            content: (
                <span className="flex items-center gap-2">
                    <ShieldCheck
                        aria-hidden
                        className="size-5 shrink-0 text-accent-text"
                    />
                    <span>
                        <strong className="font-semibold text-heading">
                            {policy.cover}
                        </strong>{' '}
                        {t('site.trust.insurance', {
                            type: policy.label.toLowerCase(),
                        })}
                    </span>
                </span>
            ),
        });
    }

    for (const accreditation of summary.accreditations) {
        const name = (
            <span className="flex items-center gap-2">
                {accreditation.logoUrl ? (
                    <img
                        src={accreditation.logoUrl}
                        alt=""
                        className="h-7 w-auto"
                        loading="lazy"
                        decoding="async"
                    />
                ) : (
                    <BadgeCheck
                        aria-hidden
                        className="size-5 shrink-0 text-accent-text"
                    />
                )}
                <span>
                    {accreditation.name}
                    {variant === 'full' && accreditation.membershipNumber && (
                        <span className="text-muted-foreground">
                            {' '}
                            · No. {accreditation.membershipNumber}
                        </span>
                    )}
                </span>
            </span>
        );

        items.push({
            key: `accreditation-${accreditation.name}`,
            content: accreditation.verificationUrl ? (
                <a
                    href={accreditation.verificationUrl}
                    className="inline-flex min-h-6 items-center underline-offset-4 hover:underline"
                    rel="noopener noreferrer"
                    target="_blank"
                >
                    {name}
                    <span className="sr-only"> {t('site.trust.verify')}</span>
                </a>
            ) : (
                name
            ),
        });
    }

    items.push({
        key: 'coverage',
        content: (
            <span className="flex items-center gap-2">
                <MapPin
                    aria-hidden
                    className="size-5 shrink-0 text-accent-text"
                />
                <span>{summary.coverageLabel}</span>
            </span>
        ),
    });

    return (
        <ul
            aria-label="Why customers trust us"
            className={cn(
                'flex flex-wrap items-center text-sm text-muted-foreground',
                variant === 'compact'
                    ? 'gap-x-6 gap-y-3'
                    : 'gap-x-8 gap-y-4 border-y py-5',
                className,
            )}
        >
            {items.map((item) => (
                <li key={item.key} className="flex items-center">
                    {item.content}
                </li>
            ))}
        </ul>
    );
}

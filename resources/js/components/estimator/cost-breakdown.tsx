import { useId } from 'react';
import { useTranslations } from '@/lib/i18n';

export type BreakdownPart = {
    label: string;
    percent: number;
    low: number;
    high: number;
    display: string;
};

/** Shades for the bar's parts, on the dark result panel. */
const SHADES = [
    'bg-gold-300',
    'bg-emerald-300',
    'bg-white',
    'bg-gold-200',
    'bg-emerald-500',
    'bg-charcoal-300',
    'bg-gold-600',
    'bg-emerald-100',
];

/**
 * "Where the money typically goes": a bar plus the same figures as a list
 * (the bar is decoration; the list carries the information).
 */
export function CostBreakdown({ parts }: { parts: BreakdownPart[] }) {
    const t = useTranslations();
    const id = useId();

    if (parts.length === 0) {
        return null;
    }

    return (
        <div className="flex flex-col gap-3 border-t border-rule pt-4">
            <h3 id={`${id}-heading`} className="font-semibold text-white">
                {t('site.estimate.breakdown.heading')}
            </h3>
            <div aria-hidden className="flex h-3 overflow-hidden rounded-full">
                {parts.map((part, index) => (
                    <span
                        key={part.label}
                        className={SHADES[index % SHADES.length]}
                        style={{ width: `${part.percent}%` }}
                    />
                ))}
            </div>
            <ul
                aria-labelledby={`${id}-heading`}
                className="flex flex-col gap-1.5 text-sm"
            >
                {parts.map((part, index) => (
                    <li key={part.label} className="flex items-start gap-2">
                        <span
                            aria-hidden
                            className={`mt-1.5 size-2.5 shrink-0 rounded-full ${SHADES[index % SHADES.length]}`}
                        />
                        <span className="text-white">
                            {part.label}: {part.percent}%{' '}
                            <span className="text-muted-foreground tabular-nums">
                                ({part.display})
                            </span>
                        </span>
                    </li>
                ))}
            </ul>
            <p className="text-sm text-muted-foreground">
                {t('site.estimate.breakdown.note')}
            </p>
        </div>
    );
}

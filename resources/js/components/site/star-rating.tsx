import { Star } from 'lucide-react';
import { useTranslations } from '@/lib/i18n';
import { cn } from '@/lib/utils';

type StarRatingProps = {
    /** 0–5, may be fractional (e.g. 4.8). */
    value: number;
    max?: number;
    size?: 'sm' | 'md';
    className?: string;
};

/**
 * Visual stars are decorative; screen readers hear "Rated 4.8 out of 5".
 * Filled stars are gold-600 on light tones (≥ 3:1 for graphics) and gold-300 on dark.
 */
export function StarRating({
    value,
    max = 5,
    size = 'md',
    className,
}: StarRatingProps) {
    const clamped = Math.max(0, Math.min(max, value));
    const t = useTranslations();
    const label = t('site.trust.rating', {
        rating: Number.isInteger(clamped) ? clamped : clamped.toFixed(1),
        max,
    });

    return (
        <span
            role="img"
            aria-label={label}
            className={cn('inline-flex items-center gap-0.5', className)}
        >
            {Array.from({ length: max }, (_, index) => {
                const fill = Math.max(0, Math.min(1, clamped - index));

                return (
                    <span
                        key={index}
                        aria-hidden
                        className="relative inline-block"
                    >
                        <Star
                            className={cn(
                                'text-charcoal-200 [.tone-charcoal_&]:text-charcoal-600 [.tone-emerald_&]:text-emerald-600',
                                size === 'sm' ? 'size-4' : 'size-5',
                            )}
                            fill="currentColor"
                            strokeWidth={0}
                        />
                        <span
                            className="absolute inset-0 overflow-hidden"
                            style={{ width: `${fill * 100}%` }}
                        >
                            <Star
                                className={cn(
                                    'text-gold-600 [.tone-charcoal_&]:text-gold-300 [.tone-emerald_&]:text-gold-300',
                                    size === 'sm' ? 'size-4' : 'size-5',
                                )}
                                fill="currentColor"
                                strokeWidth={0}
                            />
                        </span>
                    </span>
                );
            })}
        </span>
    );
}

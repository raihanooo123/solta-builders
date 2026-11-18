import { cn } from '@/lib/utils';

/**
 * Decorative crosshair and dashed arc echoing the logo's setting-out marks.
 * Drawn in the tone's --rule colour (gold-500 light / gold-300 dark). Hidden from assistive tech.
 */
export function BlueprintDetail({
    variant = 'crosshair',
    className,
}: {
    variant?: 'crosshair' | 'arc';
    className?: string;
}) {
    if (variant === 'arc') {
        return (
            <svg
                aria-hidden
                viewBox="0 0 200 200"
                fill="none"
                className={cn('pointer-events-none text-rule', className)}
            >
                <path
                    d="M10 190 A180 180 0 0 1 190 10"
                    stroke="currentColor"
                    strokeWidth="1.25"
                />
                <path
                    d="M40 190 A150 150 0 0 1 190 40"
                    stroke="currentColor"
                    strokeWidth="1.25"
                    strokeDasharray="6 6"
                    opacity="0.6"
                />
            </svg>
        );
    }

    return (
        <svg
            aria-hidden
            viewBox="0 0 120 120"
            fill="none"
            className={cn('pointer-events-none text-rule', className)}
        >
            <circle
                cx="60"
                cy="60"
                r="22"
                stroke="currentColor"
                strokeWidth="1.5"
            />
            <path
                d="M60 4v112M4 60h112"
                stroke="currentColor"
                strokeWidth="1.25"
            />
        </svg>
    );
}

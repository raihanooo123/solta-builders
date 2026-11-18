import type { ComponentProps } from 'react';
import { cn } from '@/lib/utils';

type EyebrowProps = ComponentProps<'p'> & {
    /**
     * - `bar`: short gold bar before the text.
     * - `ruled`: gold lines either side, echoing "— BUILDERS LTD —" in the logo.
     */
    variant?: 'bar' | 'ruled';
};

/** Small uppercase label above a heading. Text uses --accent-text (gold-700 / gold-300). */
export function Eyebrow({
    variant = 'bar',
    className,
    children,
    ...props
}: EyebrowProps) {
    return (
        <p
            className={cn(
                'flex items-center gap-3 font-heading text-eyebrow font-semibold text-accent-text uppercase',
                variant === 'ruled' && 'justify-center',
                className,
            )}
            {...props}
        >
            <span aria-hidden className="h-0.5 w-8 shrink-0 bg-rule" />
            <span>{children}</span>
            {variant === 'ruled' && (
                <span aria-hidden className="h-0.5 w-8 shrink-0 bg-rule" />
            )}
        </p>
    );
}

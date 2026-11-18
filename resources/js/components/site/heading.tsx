import type { ComponentProps } from 'react';
import { cn } from '@/lib/utils';

type Level = 'h1' | 'h2' | 'h3' | 'h4' | 'h5' | 'h6' | 'p';
type Size = 'display' | 'h1' | 'h2' | 'h3' | 'h4';

const sizes: Record<Size, string> = {
    display: 'text-display',
    h1: 'text-h1',
    h2: 'text-h2',
    h3: 'text-h3',
    h4: 'text-h4',
};

type HeadingProps = ComponentProps<'h2'> & {
    /** Semantic element; keep the document outline in order. */
    as?: Level;
    /** Visual size, independent of the element. Defaults to the element's own size. */
    size?: Size;
    /** Uppercase is for display sizes and short H1s only. Defaults to true for display. */
    uppercase?: boolean;
};

export function Heading({
    as = 'h2',
    size,
    uppercase,
    className,
    ...props
}: HeadingProps) {
    const Element = as;
    const visualSize: Size =
        size ?? (as === 'p' || as === 'h5' || as === 'h6' ? 'h4' : as);
    const isUppercase = uppercase ?? visualSize === 'display';

    return (
        <Element
            className={cn(
                'font-heading font-bold text-balance text-heading',
                sizes[visualSize],
                isUppercase
                    ? 'tracking-[var(--heading-tracking-caps)] uppercase'
                    : 'tracking-[var(--heading-tracking)]',
                visualSize === 'h4' && 'font-semibold',
                className,
            )}
            {...props}
        />
    );
}

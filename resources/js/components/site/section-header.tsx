import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';
import { Eyebrow } from './eyebrow';
import { Heading } from './heading';

type SectionHeaderProps = {
    id?: string;
    eyebrow?: ReactNode;
    title: ReactNode;
    intro?: ReactNode;
    as?: 'h1' | 'h2' | 'h3';
    size?: 'display' | 'h1' | 'h2' | 'h3';
    uppercase?: boolean;
    align?: 'start' | 'center';
    actions?: ReactNode;
    className?: string;
};

/** Eyebrow, heading and intro paragraph. Pass `id` and reference it from the Section's aria-labelledby. */
export function SectionHeader({
    id,
    eyebrow,
    title,
    intro,
    as = 'h2',
    size,
    uppercase,
    align = 'start',
    actions,
    className,
}: SectionHeaderProps) {
    const centred = align === 'center';

    return (
        <header
            className={cn(
                'flex max-w-3xl flex-col gap-4',
                centred && 'mx-auto items-center text-center',
                className,
            )}
        >
            {eyebrow && (
                <Eyebrow variant={centred ? 'ruled' : 'bar'}>{eyebrow}</Eyebrow>
            )}
            <Heading id={id} as={as} size={size} uppercase={uppercase}>
                {title}
            </Heading>
            {intro && (
                <p className="max-w-[65ch] text-lead text-pretty text-muted-foreground">
                    {intro}
                </p>
            )}
            {actions && (
                <div className="mt-2 flex flex-wrap gap-3">{actions}</div>
            )}
        </header>
    );
}

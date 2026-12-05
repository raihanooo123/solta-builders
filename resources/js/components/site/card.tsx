import { Slot } from '@radix-ui/react-slot';
import type { ComponentProps } from 'react';
import { cn } from '@/lib/utils';

type CardProps = ComponentProps<'article'> & {
    /**
     * - `default`: surface with a hairline border.
     * - `interactive`: whole card is clickable (put a stretched link inside, see CardLink);
     *   gains a gold top rule and lift on hover/focus.
     * - `inverse`: emerald surface for emphasis on light sections.
     */
    variant?: 'default' | 'interactive' | 'inverse';
};

export function Card({ variant = 'default', className, ...props }: CardProps) {
    return (
        <article
            className={cn(
                'relative flex flex-col overflow-hidden rounded-sm border bg-card text-card-foreground',
                variant === 'interactive' &&
                    // Focus ring on the card itself: the card clips overflow, so a ring drawn by the link would be cut off.
                    'group/card transition-[transform,box-shadow] duration-250 ease-[var(--ease-site)] before:absolute before:inset-x-0 before:top-0 before:z-10 before:h-1 before:origin-left before:scale-x-0 before:bg-rule before:transition-transform before:duration-250 focus-within:-translate-y-0.5 focus-within:shadow-lg focus-within:before:scale-x-100 hover:-translate-y-0.5 hover:shadow-lg hover:before:scale-x-100 has-[a:focus-visible]:outline-3 has-[a:focus-visible]:outline-offset-2 has-[a:focus-visible]:outline-ring',
                variant === 'inverse' && 'tone-emerald border-transparent',
                className,
            )}
            {...props}
        />
    );
}

type CardMediaProps = ComponentProps<'div'> & {
    /** Fixed ratio reserves space before the image loads (prevents layout shift). */
    ratio?: '4/3' | '16/9' | '3/2' | '1/1';
};

const ratios = {
    '4/3': 'aspect-[4/3]',
    '16/9': 'aspect-video',
    '3/2': 'aspect-[3/2]',
    '1/1': 'aspect-square',
} as const;

export function CardMedia({
    ratio = '4/3',
    className,
    ...props
}: CardMediaProps) {
    return (
        <div
            className={cn(
                'relative overflow-hidden bg-muted [&_img]:size-full [&_img]:object-cover',
                ratios[ratio],
                className,
            )}
            {...props}
        />
    );
}

export function CardBody({ className, ...props }: ComponentProps<'div'>) {
    return (
        <div
            className={cn('flex flex-1 flex-col gap-3 p-5 sm:p-6', className)}
            {...props}
        />
    );
}

export function CardFooter({ className, ...props }: ComponentProps<'div'>) {
    return (
        <div
            className={cn(
                'mt-auto flex items-center gap-3 border-t px-5 py-4 sm:px-6',
                className,
            )}
            {...props}
        />
    );
}

/**
 * The card's primary link. Its ::after covers the whole card so the card is
 * one click target, while the accessible name stays the link text.
 */
export function CardLink({
    asChild = false,
    className,
    ...props
}: ComponentProps<'a'> & { asChild?: boolean }) {
    const Comp = asChild ? Slot : 'a';

    return (
        <Comp
            className={cn(
                'text-heading after:absolute after:inset-0 after:z-0 hover:underline focus-visible:outline-none',
                className,
            )}
            {...props}
        />
    );
}

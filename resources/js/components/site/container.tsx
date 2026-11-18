import type { ComponentProps } from 'react';
import { cn } from '@/lib/utils';

const widths = {
    default: 'max-w-site',
    narrow: 'max-w-site-narrow',
    wide: 'max-w-site-wide',
} as const;

type ContainerProps = ComponentProps<'div'> & {
    width?: keyof typeof widths;
};

/** Centred content column with responsive gutters (16 / 24 / 32px). */
export function Container({
    width = 'default',
    className,
    ...props
}: ContainerProps) {
    return (
        <div
            className={cn(
                'mx-auto w-full px-4 sm:px-6 lg:px-8',
                widths[width],
                className,
            )}
            {...props}
        />
    );
}

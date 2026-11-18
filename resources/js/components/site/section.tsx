import type { ComponentProps } from 'react';
import { cn } from '@/lib/utils';
import { Container } from './container';
import { ToneProvider, toneClass } from './tone';
import type { Tone } from './tone';

type SectionProps = ComponentProps<'section'> & {
    tone?: Tone;
    spacing?: 'default' | 'compact' | 'none';
    /** Thin gold blueprint grid behind the content. */
    blueprint?: boolean;
    width?: ComponentProps<typeof Container>['width'];
    /** Render children directly instead of inside a Container. */
    bleed?: boolean;
};

/**
 * Page band with a colour tone. Descendants read the tone from context, and
 * all semantic colour tokens are re-pointed for it in CSS.
 * Pass `aria-labelledby` with the id of the section's heading.
 */
export function Section({
    tone = 'paper',
    spacing = 'default',
    blueprint = false,
    width,
    bleed = false,
    className,
    children,
    ...props
}: SectionProps) {
    return (
        <ToneProvider value={tone}>
            <section
                data-tone={tone}
                className={cn(
                    toneClass(tone),
                    'relative isolate',
                    spacing === 'default' && 'py-section',
                    spacing === 'compact' && 'py-section-sm',
                    blueprint && 'bg-blueprint',
                    className,
                )}
                {...props}
            >
                {bleed ? (
                    children
                ) : (
                    <Container width={width}>{children}</Container>
                )}
            </section>
        </ToneProvider>
    );
}

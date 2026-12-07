import { useId } from 'react';
import { Heading } from '@/components/site/heading';
import type { ProcessSectionData } from '@/generated/types';
import { useTranslations } from '@/lib/i18n';
import { cn } from '@/lib/utils';

/**
 * "What happens next?" (the "quote" page's How-we-work section), compact:
 * beside the quote form, on the thanks page and after a callback request.
 */
export function NextSteps({
    steps,
    headingLevel = 'h2',
    className,
}: {
    steps: ProcessSectionData;
    headingLevel?: 'h2' | 'h3';
    className?: string;
}) {
    const t = useTranslations();
    const id = useId();

    return (
        <aside
            aria-labelledby={`${id}-heading`}
            className={cn('rounded-sm border bg-white p-5 sm:p-6', className)}
        >
            <Heading as={headingLevel} size="h4" id={`${id}-heading`}>
                {steps.heading}
            </Heading>
            {steps.intro && (
                <p className="mt-2 text-muted-foreground">{steps.intro}</p>
            )}
            <ol className="mt-4 flex flex-col gap-4">
                {steps.steps.map((step, index) => (
                    <li key={step.title} className="flex gap-4">
                        <span
                            aria-hidden
                            className="flex size-8 shrink-0 items-center justify-center rounded-full bg-emerald-50 font-heading font-bold text-emerald-800 tabular-nums"
                        >
                            {index + 1}
                        </span>
                        <div className="flex flex-col gap-1">
                            <p className="font-semibold text-heading">
                                <span className="sr-only">
                                    {t('site.home.step', { number: index + 1 })}
                                    :{' '}
                                </span>
                                {step.title}
                            </p>
                            {step.body && (
                                <p className="text-muted-foreground">
                                    {step.body}
                                </p>
                            )}
                        </div>
                    </li>
                ))}
            </ol>
        </aside>
    );
}

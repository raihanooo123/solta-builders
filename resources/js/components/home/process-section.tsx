import { Heading } from '@/components/site/heading';
import { Section } from '@/components/site/section';
import { SectionHeader } from '@/components/site/section-header';
import type { ProcessSectionData } from '@/generated/types';
import { useTranslations } from '@/lib/i18n';

/** Numbered steps; the order comes from the admin, the numbers from the order. */
export function ProcessSection({ section }: { section: ProcessSectionData }) {
    const t = useTranslations();

    return (
        <Section tone="emerald" blueprint aria-labelledby="process-heading">
            <SectionHeader
                id="process-heading"
                eyebrow={section.eyebrow}
                title={section.heading}
                intro={section.intro}
            />
            <ol className="mt-12 grid gap-x-6 gap-y-10 sm:grid-cols-2 lg:grid-cols-[repeat(auto-fit,minmax(12rem,1fr))]">
                {section.steps.map((step, index) => (
                    <li
                        key={step.title}
                        className="flex flex-col gap-3 border-t-2 border-rule pt-5"
                    >
                        <span
                            className="font-heading text-h2 leading-none font-bold text-accent-text tabular-nums"
                            aria-hidden
                        >
                            {String(index + 1).padStart(2, '0')}
                        </span>
                        <Heading as="h3" size="h4">
                            <span className="sr-only">
                                {t('site.home.step', { number: index + 1 })}
                                :{' '}
                            </span>
                            {step.title}
                        </Heading>
                        {step.body && (
                            <p className="text-muted-foreground">{step.body}</p>
                        )}
                    </li>
                ))}
            </ol>
        </Section>
    );
}

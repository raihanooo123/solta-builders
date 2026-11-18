import { ChevronDown } from 'lucide-react';
import { Section } from '@/components/site/section';
import { SectionHeader } from '@/components/site/section-header';
import type { FaqsSectionData } from '@/generated/types';

/** Native <details>: keyboard and screen-reader support, no JavaScript. */
export function FaqsSection({ section }: { section: FaqsSectionData }) {
    return (
        <Section tone="white" aria-labelledby="faqs-heading">
            <div className="grid gap-10 lg:grid-cols-12">
                <SectionHeader
                    id="faqs-heading"
                    eyebrow={section.eyebrow}
                    title={section.heading}
                    intro={section.intro}
                    className="lg:col-span-4"
                />
                <div className="divide-y border-y lg:col-span-8">
                    {section.faqs.map((faq) => (
                        <details key={faq.question} className="group">
                            <summary className="flex min-h-14 cursor-pointer list-none items-center justify-between gap-4 py-4 font-heading text-lg font-semibold text-heading [&::-webkit-details-marker]:hidden">
                                <h3>{faq.question}</h3>
                                <ChevronDown
                                    aria-hidden
                                    className="size-5 shrink-0 text-accent-text transition-transform group-open:rotate-180 motion-reduce:transition-none"
                                />
                            </summary>
                            <div className="flex max-w-[65ch] flex-col gap-3 pb-6 text-muted-foreground">
                                {faq.answer.split(/\n{2,}/).map((paragraph) => (
                                    <p key={paragraph}>{paragraph}</p>
                                ))}
                            </div>
                        </details>
                    ))}
                </div>
            </div>
        </Section>
    );
}

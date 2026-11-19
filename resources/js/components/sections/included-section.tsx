import { Check } from 'lucide-react';
import { Section } from '@/components/site/section';
import { SectionHeader } from '@/components/site/section-header';
import type { IncludedSectionData } from '@/generated/types';

export function IncludedSection({ section }: { section: IncludedSectionData }) {
    return (
        <Section tone="white" aria-labelledby="included-heading">
            <SectionHeader
                id="included-heading"
                eyebrow={section.eyebrow}
                title={section.heading}
                intro={section.intro}
            />
            <ul className="mt-10 grid gap-x-8 gap-y-4 sm:grid-cols-2">
                {section.items.map((item) => (
                    <li key={item} className="flex gap-3">
                        <Check
                            aria-hidden
                            className="mt-0.5 size-5 shrink-0 text-emerald-700"
                        />
                        <span>{item}</span>
                    </li>
                ))}
            </ul>
        </Section>
    );
}

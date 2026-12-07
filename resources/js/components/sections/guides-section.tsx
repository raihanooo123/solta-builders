import { Link } from '@inertiajs/react';
import { ArrowRight } from 'lucide-react';
import { GuideCard } from '@/components/guides/guide-card';
import { Section } from '@/components/site/section';
import { SectionHeader } from '@/components/site/section-header';
import { Button } from '@/components/ui/button';
import type { GuidesSectionData } from '@/generated/types';
import { useTranslations } from '@/lib/i18n';

/** Guides linked to a service or area; the server hides it when there are none. */
export function GuidesSection({ section }: { section: GuidesSectionData }) {
    const t = useTranslations();

    return (
        <Section tone="sunken" aria-labelledby="guides-heading">
            <div className="flex flex-col gap-6 sm:flex-row sm:items-end sm:justify-between">
                <SectionHeader
                    id="guides-heading"
                    eyebrow={section.eyebrow}
                    title={section.heading}
                    intro={section.intro}
                />
                <Button asChild variant="link">
                    <Link href={section.allHref}>
                        {t('site.guides.all')}
                        <ArrowRight aria-hidden className="size-4" />
                    </Link>
                </Button>
            </div>
            <ul className="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                {section.guides.map((guide) => (
                    <li key={guide.href} className="flex">
                        <GuideCard guide={guide} />
                    </li>
                ))}
            </ul>
        </Section>
    );
}

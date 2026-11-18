import { Link } from '@inertiajs/react';
import { Phone } from 'lucide-react';
import { BlueprintDetail } from '@/components/site/blueprint-detail';
import { Section } from '@/components/site/section';
import { SectionHeader } from '@/components/site/section-header';
import { Button } from '@/components/ui/button';
import type { CtaBandSectionData } from '@/generated/types';
import { useTranslations } from '@/lib/i18n';

export function CtaBandSection({ section }: { section: CtaBandSectionData }) {
    const t = useTranslations();

    return (
        <Section
            tone="charcoal"
            blueprint
            aria-labelledby="cta-heading"
            className="overflow-hidden"
        >
            <BlueprintDetail
                variant="arc"
                className="absolute -top-16 -right-16 -z-10 hidden size-80 opacity-60 md:block"
            />
            <SectionHeader
                id="cta-heading"
                eyebrow={section.eyebrow}
                title={section.heading}
                intro={section.intro}
                actions={
                    <>
                        <Button asChild size="xl">
                            <Link href={section.cta.href}>
                                {section.cta.label}
                            </Link>
                        </Button>
                        {section.phone && (
                            <Button asChild size="xl" variant="outline">
                                <a
                                    href={section.phone.href}
                                    aria-label={t('site.home.call', {
                                        phone: section.phone.label,
                                    })}
                                >
                                    <Phone aria-hidden />
                                    <span className="tabular-nums">
                                        {section.phone.label}
                                    </span>
                                </a>
                            </Button>
                        )}
                    </>
                }
            />
        </Section>
    );
}

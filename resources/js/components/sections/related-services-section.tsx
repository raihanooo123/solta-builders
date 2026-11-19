import { Link } from '@inertiajs/react';
import { ArrowRight } from 'lucide-react';
import { Card, CardBody, CardLink } from '@/components/site/card';
import { Heading } from '@/components/site/heading';
import { Section } from '@/components/site/section';
import { SectionHeader } from '@/components/site/section-header';
import type { RelatedServicesSectionData } from '@/generated/types';

export function RelatedServicesSection({
    section,
}: {
    section: RelatedServicesSectionData;
}) {
    return (
        <Section tone="paper" aria-labelledby="related-heading">
            <SectionHeader
                id="related-heading"
                eyebrow={section.eyebrow}
                title={section.heading}
                intro={section.intro}
            />
            <ul className="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                {section.services.map((service) => (
                    <li key={service.href} className="flex">
                        <Card variant="interactive" className="w-full bg-white">
                            <CardBody className="gap-2">
                                <Heading
                                    as="h3"
                                    size="h4"
                                    className="flex items-start justify-between gap-3"
                                >
                                    <CardLink asChild>
                                        <Link href={service.href}>
                                            {service.name}
                                        </Link>
                                    </CardLink>
                                    <ArrowRight
                                        aria-hidden
                                        className="mt-0.5 size-5 shrink-0 text-accent-text"
                                    />
                                </Heading>
                                <p className="text-muted-foreground">
                                    {service.summary}
                                </p>
                            </CardBody>
                        </Card>
                    </li>
                ))}
            </ul>
        </Section>
    );
}

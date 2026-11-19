import { Link } from '@inertiajs/react';
import { ArrowRight } from 'lucide-react';
import { BlueprintDetail } from '@/components/site/blueprint-detail';
import { Card, CardBody, CardLink, CardMedia } from '@/components/site/card';
import { Heading } from '@/components/site/heading';
import { ResponsiveImage } from '@/components/site/responsive-image';
import { Section } from '@/components/site/section';
import { SectionHeader } from '@/components/site/section-header';
import { Button } from '@/components/ui/button';
import type { ServicesSectionData } from '@/generated/types';
import { useTranslations } from '@/lib/i18n';

export function ServicesSection({ section }: { section: ServicesSectionData }) {
    const t = useTranslations();

    return (
        <Section tone="paper" aria-labelledby="services-heading">
            <SectionHeader
                id="services-heading"
                eyebrow={section.eyebrow}
                title={section.heading}
                intro={section.intro}
            />
            {section.categoryNav && (
                <nav aria-label={t('site.services.jump_to')} className="mt-8">
                    <ul className="flex flex-wrap gap-2">
                        {section.categories.map((category) => (
                            <li key={category.slug}>
                                <a
                                    href={`#${category.slug}`}
                                    className="inline-flex min-h-11 items-center rounded-sm border border-border bg-white px-4 font-semibold text-heading hover:border-emerald-700 hover:bg-accent"
                                >
                                    {category.name}
                                </a>
                            </li>
                        ))}
                    </ul>
                </nav>
            )}
            <div className="mt-12 flex flex-col gap-12">
                {section.categories.map((category) => (
                    <div
                        key={category.slug}
                        id={category.slug}
                        className="scroll-mt-24"
                    >
                        <div className="mb-5 flex flex-col gap-1 border-b border-rule/40 pb-3">
                            <Heading as="h3" size="h3">
                                {category.name}
                            </Heading>
                            {category.summary && (
                                <p className="max-w-[65ch] text-muted-foreground">
                                    {category.summary}
                                </p>
                            )}
                        </div>
                        <ul className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            {category.services.map((service) => (
                                <li key={service.href} className="flex">
                                    <Card
                                        variant="interactive"
                                        className="w-full bg-white"
                                    >
                                        {service.image ? (
                                            <CardMedia ratio="16/9">
                                                <ResponsiveImage
                                                    image={service.image}
                                                    alt=""
                                                    sizes="(min-width: 1024px) 33vw, (min-width: 640px) 50vw, 100vw"
                                                />
                                            </CardMedia>
                                        ) : null}
                                        <CardBody className="gap-2">
                                            <Heading
                                                as="h4"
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
                                                    className="mt-0.5 size-5 shrink-0 text-accent-text transition-transform group-hover/card:translate-x-0.5"
                                                />
                                            </Heading>
                                            <p className="text-muted-foreground">
                                                {service.summary}
                                            </p>
                                        </CardBody>
                                        {!service.image && (
                                            <BlueprintDetail
                                                variant="crosshair"
                                                className="absolute -right-6 -bottom-6 size-20 opacity-40"
                                            />
                                        )}
                                    </Card>
                                </li>
                            ))}
                        </ul>
                    </div>
                ))}
            </div>
            {section.allHref && (
                <div className="mt-10">
                    <Button asChild variant="secondary" size="lg">
                        <Link href={section.allHref}>
                            {t('site.home.all_services')}
                            <ArrowRight aria-hidden />
                        </Link>
                    </Button>
                </div>
            )}
        </Section>
    );
}

import { Link } from '@inertiajs/react';
import { ArrowRight, Info } from 'lucide-react';
import { BlueprintDetail } from '@/components/site/blueprint-detail';
import { Card, CardBody, CardLink, CardMedia } from '@/components/site/card';
import { Heading } from '@/components/site/heading';
import { ResponsiveImage } from '@/components/site/responsive-image';
import { Section } from '@/components/site/section';
import { SectionHeader } from '@/components/site/section-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import type { ProjectsSectionData } from '@/generated/types';
import { useTranslations } from '@/lib/i18n';

/**
 * Anything that isn't Solta's own completed work carries a visible badge and
 * disclosure (earlier team work, or an example of the type of project).
 */
export function ProjectsSection({ section }: { section: ProjectsSectionData }) {
    const t = useTranslations();

    return (
        <Section tone="paper" aria-labelledby="projects-heading">
            <SectionHeader
                id="projects-heading"
                eyebrow={section.eyebrow}
                title={section.heading}
                intro={section.intro}
            />
            <ul className="mt-12 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                {section.projects.map((project) => (
                    <li key={project.href} className="flex">
                        <Card variant="interactive" className="w-full bg-white">
                            <CardMedia
                                ratio="4/3"
                                className="relative bg-emerald-800"
                            >
                                {project.image ? (
                                    <ResponsiveImage
                                        image={project.image}
                                        sizes="(min-width: 1024px) 33vw, (min-width: 640px) 50vw, 100vw"
                                    />
                                ) : (
                                    <div
                                        aria-hidden
                                        className="tone-emerald size-full bg-blueprint"
                                    >
                                        <BlueprintDetail
                                            variant="crosshair"
                                            className="absolute top-1/2 left-1/2 size-24 -translate-1/2"
                                        />
                                    </div>
                                )}
                                {project.badge && (
                                    <Badge
                                        variant="gold"
                                        className="absolute top-3 left-3 z-10 shadow"
                                    >
                                        {project.badge}
                                    </Badge>
                                )}
                            </CardMedia>
                            <CardBody className="gap-2">
                                {(project.serviceName ||
                                    project.locationLabel) && (
                                    <p className="text-sm font-semibold tracking-[0.06em] text-accent-text uppercase">
                                        {[
                                            project.serviceName,
                                            project.locationLabel,
                                        ]
                                            .filter(Boolean)
                                            .join(' · ')}
                                    </p>
                                )}
                                <Heading as="h3" size="h4">
                                    <CardLink asChild>
                                        <Link href={project.href}>
                                            {project.title}
                                        </Link>
                                    </CardLink>
                                </Heading>
                                <p className="text-muted-foreground">
                                    {project.summary}
                                </p>
                                {project.disclosure && (
                                    <p className="mt-2 flex gap-2 border-t pt-3 text-sm text-muted-foreground">
                                        <Info
                                            aria-hidden
                                            className="mt-0.5 size-4 shrink-0"
                                        />
                                        {project.disclosure}
                                    </p>
                                )}
                            </CardBody>
                        </Card>
                    </li>
                ))}
            </ul>
            <div className="mt-10">
                <Button asChild variant="secondary" size="lg">
                    <Link href={section.allHref}>
                        {t('site.home.all_projects')}
                        <ArrowRight aria-hidden />
                    </Link>
                </Button>
            </div>
        </Section>
    );
}

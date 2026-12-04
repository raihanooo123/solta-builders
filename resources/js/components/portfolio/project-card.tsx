import { Link } from '@inertiajs/react';
import { Info } from 'lucide-react';
import { BlueprintDetail } from '@/components/site/blueprint-detail';
import { Card, CardBody, CardLink, CardMedia } from '@/components/site/card';
import { Heading } from '@/components/site/heading';
import { ResponsiveImage } from '@/components/site/responsive-image';
import { Badge } from '@/components/ui/badge';
import type { ProjectCardData } from '@/generated/types';

/**
 * Anything that isn't Solta's own completed work carries a visible badge and
 * disclosure (earlier team work, or an example of the type of project).
 */
export function ProjectCard({
    project,
    headingLevel = 'h3',
}: {
    project: ProjectCardData;
    headingLevel?: 'h2' | 'h3';
}) {
    return (
        <Card variant="interactive" className="w-full bg-white">
            <CardMedia ratio="4/3" className="relative bg-emerald-800">
                {project.image ? (
                    <ResponsiveImage
                        image={project.image}
                        sizes="(min-width: 1024px) 33vw, (min-width: 640px) 50vw, 100vw"
                        className="size-full object-cover"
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
                {(project.serviceName || project.locationLabel) && (
                    <p className="text-sm font-semibold tracking-[0.06em] text-accent-text uppercase">
                        {[project.serviceName, project.locationLabel]
                            .filter(Boolean)
                            .join(' · ')}
                    </p>
                )}
                <Heading as={headingLevel} size="h4">
                    <CardLink asChild>
                        <Link href={project.href}>{project.title}</Link>
                    </CardLink>
                </Heading>
                <p className="text-muted-foreground">{project.summary}</p>
                {project.disclosure && (
                    <p className="mt-2 flex gap-2 border-t pt-3 text-sm text-muted-foreground">
                        <Info aria-hidden className="mt-0.5 size-4 shrink-0" />
                        {project.disclosure}
                    </p>
                )}
            </CardBody>
        </Card>
    );
}

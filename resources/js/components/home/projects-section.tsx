import { Link } from '@inertiajs/react';
import { ArrowRight } from 'lucide-react';
import { BentoGrid } from '@/components/portfolio/bento-grid';
import { ProjectCard } from '@/components/portfolio/project-card';
import { Section } from '@/components/site/section';
import { SectionHeader } from '@/components/site/section-header';
import { Button } from '@/components/ui/button';
import type { ProjectsSectionData } from '@/generated/types';
import { useTranslations } from '@/lib/i18n';

/**
 * Projects on the home page ("Featured work": a bento strip) and on service
 * and area pages (cards). Real work only, each labelled by type.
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
            {section.bento ? (
                <BentoGrid projects={section.projects} className="mt-12" />
            ) : (
                <ul className="mt-12 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    {section.projects.map((project) => (
                        <li key={project.href} className="flex">
                            <ProjectCard project={project} />
                        </li>
                    ))}
                </ul>
            )}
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

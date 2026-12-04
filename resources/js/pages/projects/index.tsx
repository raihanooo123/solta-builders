import { BentoGrid } from '@/components/portfolio/bento-grid';
import { PortfolioFilters } from '@/components/portfolio/portfolio-filters';
import { ProjectCard } from '@/components/portfolio/project-card';
import { PageSections } from '@/components/sections/page-sections';
import { PageMeta } from '@/components/site/page-meta';
import { Section } from '@/components/site/section';
import { SectionHeader } from '@/components/site/section-header';
import type { PortfolioData, SeoData } from '@/generated/types';
import type { HomeSection } from '@/types/home';

/**
 * /projects: hero, then real work (bento grid with filters once the
 * portfolio minimum is met, a labelled list before that), then "Project
 * types we deliver" (examples, never mixed in), then the call to action.
 */
export default function ProjectsIndex({
    sections,
    portfolio,
    seo,
}: {
    sections: HomeSection[];
    portfolio: PortfolioData;
    seo: SeoData;
}) {
    const [hero, ...rest] = sections;

    return (
        <>
            <PageMeta seo={seo} />
            {hero && <PageSections sections={[hero]} />}

            {(portfolio.projects.length > 0 ||
                portfolio.service ||
                portfolio.area) && (
                <Section tone="paper" aria-labelledby="portfolio-heading">
                    <div className="flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
                        <SectionHeader
                            id="portfolio-heading"
                            eyebrow={portfolio.eyebrow}
                            title={portfolio.heading}
                            intro={portfolio.intro}
                        />
                        {portfolio.minimumMet && (
                            <PortfolioFilters portfolio={portfolio} />
                        )}
                    </div>
                    <p
                        role="status"
                        className="mt-6 text-sm text-muted-foreground"
                    >
                        {(portfolio.service ||
                            portfolio.area ||
                            portfolio.projects.length === 0) &&
                            portfolio.resultsLabel}
                    </p>
                    {portfolio.minimumMet ? (
                        <BentoGrid
                            projects={portfolio.projects}
                            className="mt-6 [view-transition-name:portfolio-grid]"
                        />
                    ) : (
                        <ul className="mt-6 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                            {portfolio.projects.map((project) => (
                                <li key={project.href} className="flex">
                                    <ProjectCard project={project} />
                                </li>
                            ))}
                        </ul>
                    )}
                </Section>
            )}

            {portfolio.examples.length > 0 && (
                <Section tone="sunken" aria-labelledby="examples-heading">
                    <SectionHeader
                        id="examples-heading"
                        title={portfolio.examplesHeading}
                        intro={portfolio.examplesIntro}
                    />
                    <ul className="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                        {portfolio.examples.map((project) => (
                            <li key={project.href} className="flex">
                                <ProjectCard project={project} />
                            </li>
                        ))}
                    </ul>
                </Section>
            )}

            <PageSections sections={rest} />
        </>
    );
}

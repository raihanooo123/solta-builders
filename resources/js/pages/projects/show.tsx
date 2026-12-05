import { Link } from '@inertiajs/react';
import { Info } from 'lucide-react';
import { BeforeAfter } from '@/components/portfolio/before-after';
import { Gallery } from '@/components/portfolio/gallery';
import { XrayReveal } from '@/components/portfolio/xray-reveal';
import { Breadcrumbs } from '@/components/site/breadcrumbs';
import { Heading } from '@/components/site/heading';
import { PageMeta } from '@/components/site/page-meta';
import { ResponsiveImage } from '@/components/site/responsive-image';
import { Section } from '@/components/site/section';
import { StarRating } from '@/components/site/star-rating';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import type { ProjectPageData, SeoData } from '@/generated/types';
import { useTranslations } from '@/lib/i18n';

/**
 * A project. Anything that isn't Solta's own completed work shows its badge
 * and disclosure beside the title, before anything else.
 */
export default function ProjectShow({
    project,
    seo,
    revealPreview = false,
}: {
    project: ProjectPageData;
    seo: SeoData;
    /** Set only on the admin preview (signed link). */
    revealPreview?: boolean;
}) {
    const t = useTranslations();

    return (
        <>
            <PageMeta seo={seo} />
            <Section
                tone="paper"
                spacing="compact"
                aria-labelledby="project-title"
            >
                <div className="grid gap-10 lg:grid-cols-12 lg:items-start">
                    <div className="flex flex-col gap-5 lg:col-span-6">
                        <Breadcrumbs items={project.breadcrumbs} />
                        {project.badge && (
                            <Badge variant="gold" className="self-start">
                                {project.badge}
                            </Badge>
                        )}
                        <Heading
                            as="h1"
                            id="project-title"
                            size="h1"
                            className="text-balance"
                        >
                            {project.title}
                        </Heading>
                        {project.disclosure && (
                            <p className="flex gap-2 rounded-sm border-l-4 border-gold-500 bg-gold-50 p-3 text-sm text-charcoal-900">
                                <Info
                                    aria-hidden
                                    className="mt-0.5 size-4 shrink-0"
                                />
                                {project.disclosure}
                            </p>
                        )}
                        <p className="text-lead text-muted-foreground">
                            {project.summary}
                        </p>
                        {project.facts.length > 0 && (
                            <dl className="grid grid-cols-2 gap-x-6 gap-y-3 border-y py-4 sm:grid-cols-3">
                                {project.facts.map((fact) => (
                                    <div key={fact.label}>
                                        <dt className="text-xs font-semibold tracking-[0.08em] text-accent-text uppercase">
                                            {fact.label}
                                        </dt>
                                        <dd className="font-semibold text-foreground">
                                            {fact.value}
                                        </dd>
                                    </div>
                                ))}
                            </dl>
                        )}
                        <div>
                            <Button asChild size="lg">
                                <Link href={project.cta.href}>
                                    {project.cta.label}
                                </Link>
                            </Button>
                        </div>
                    </div>
                    {project.cover && (
                        <div className="overflow-hidden rounded-sm lg:col-span-6">
                            <ResponsiveImage
                                image={project.cover}
                                priority
                                className="aspect-[4/3] w-full object-cover"
                            />
                        </div>
                    )}
                </div>
            </Section>

            {project.story.length > 0 && (
                <Section tone="paper" spacing="compact" className="pt-0">
                    <div className="grid max-w-5xl gap-8 md:grid-cols-2">
                        {project.story.map((part) => (
                            <section
                                key={part.heading}
                                aria-label={part.heading}
                            >
                                <Heading as="h2" size="h3">
                                    {part.heading}
                                </Heading>
                                <p className="mt-3 whitespace-pre-line text-foreground">
                                    {part.text}
                                </p>
                            </section>
                        ))}
                    </div>
                </Section>
            )}

            {project.reveal && (
                <Section id="x-ray" tone="white" aria-labelledby="xray-heading">
                    {revealPreview && (
                        <p className="mb-6 flex gap-2 rounded-sm border-l-4 border-gold-500 bg-gold-50 p-3 text-sm text-charcoal-900">
                            <Info
                                aria-hidden
                                className="mt-0.5 size-4 shrink-0"
                            />
                            {t('site.portfolio.reveal.preview')}
                        </p>
                    )}
                    <div className="grid gap-8 lg:grid-cols-12 lg:items-start">
                        <div className="flex flex-col gap-3 lg:col-span-4">
                            <Heading as="h2" id="xray-heading">
                                {t('site.portfolio.reveal.heading')}
                            </Heading>
                            <p className="text-muted-foreground">
                                {t('site.portfolio.reveal.intro')}
                            </p>
                        </div>
                        <div className="lg:col-span-8">
                            <XrayReveal reveal={project.reveal} />
                        </div>
                    </div>
                </Section>
            )}

            {project.comparisons.length > 0 && (
                <Section tone="sunken" aria-labelledby="compare-heading">
                    <Heading as="h2" id="compare-heading">
                        {t('site.portfolio.compare')}
                    </Heading>
                    <div className="mt-8 grid gap-8 lg:grid-cols-2">
                        {project.comparisons.map((pair, index) => (
                            <BeforeAfter key={index} pair={pair} />
                        ))}
                    </div>
                </Section>
            )}

            {project.gallery.length > 1 && (
                <Section tone="paper" aria-labelledby="gallery-heading">
                    <Heading as="h2" id="gallery-heading">
                        {t('site.portfolio.gallery')}
                    </Heading>
                    <div className="mt-8">
                        <Gallery images={project.gallery} />
                    </div>
                </Section>
            )}

            {project.testimonials.length > 0 && (
                <Section tone="white" aria-labelledby="reviews-heading">
                    <Heading as="h2" id="reviews-heading">
                        {t('site.portfolio.reviews')}
                    </Heading>
                    <ul className="mt-8 grid gap-6 md:grid-cols-2">
                        {project.testimonials.map((review) => (
                            <li
                                key={review.body}
                                className="flex flex-col gap-3 rounded-sm border bg-white p-6"
                            >
                                {review.rating !== null && (
                                    <StarRating value={review.rating} />
                                )}
                                <blockquote className="text-foreground">
                                    “{review.body}”
                                </blockquote>
                                <p className="text-sm text-muted-foreground">
                                    {review.authorName}
                                    {review.authorLocation &&
                                        `, ${review.authorLocation}`}
                                </p>
                            </li>
                        ))}
                    </ul>
                </Section>
            )}
        </>
    );
}

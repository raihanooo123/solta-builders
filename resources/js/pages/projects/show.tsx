import { Link } from '@inertiajs/react';
import { Info } from 'lucide-react';
import { CtaBandSection } from '@/components/home/cta-band-section';
import { BeforeAfter } from '@/components/portfolio/before-after';
import { BuildTimeline } from '@/components/portfolio/build-timeline';
import { Gallery } from '@/components/portfolio/gallery';
import { XrayReveal } from '@/components/portfolio/xray-reveal';
import { Breadcrumbs } from '@/components/site/breadcrumbs';
import { Heading } from '@/components/site/heading';
import { ReviewCard } from '@/components/reviews/review-card';
import { PageMeta } from '@/components/site/page-meta';
import { ResponsiveImage } from '@/components/site/responsive-image';
import { Section } from '@/components/site/section';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { TapToPlayVideo } from '@/components/video/tap-to-play-video';
import type { ProjectPageData, SeoData } from '@/generated/types';
import { useEnquiryContext } from '@/lib/enquiry-context';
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
    useEnquiryContext({ service: project.serviceName ?? null });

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

            {(project.brief || project.featuredReview) && (
                <Section tone="paper" spacing="compact" className="pt-0">
                    <div className="grid gap-6 md:grid-cols-2 md:items-start">
                        {project.brief && (
                            <section
                                aria-labelledby="brief-heading"
                                className="rounded-sm border-l-4 border-rule bg-white p-6"
                            >
                                <Heading as="h2" size="h4" id="brief-heading">
                                    {t('site.portfolio.brief')}
                                </Heading>
                                <p className="mt-3 text-lead">
                                    {project.brief}
                                </p>
                            </section>
                        )}
                        {project.featuredReview && (
                            <section
                                aria-labelledby="verdict-heading"
                                className="flex flex-col gap-3"
                            >
                                <Heading as="h2" size="h4" id="verdict-heading">
                                    {t('site.portfolio.client_verdict')}
                                </Heading>
                                <ReviewCard
                                    review={project.featuredReview}
                                    className="border-l-4 border-l-gold-500"
                                />
                            </section>
                        )}
                    </div>
                </Section>
            )}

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

            {project.video && (
                <Section tone="white" aria-labelledby="video-heading">
                    <div className="max-w-4xl">
                        <Heading as="h2" id="video-heading" className="sr-only">
                            {project.video.title}
                        </Heading>
                        <TapToPlayVideo video={project.video} />
                    </div>
                </Section>
            )}

            {project.timeline && <BuildTimeline timeline={project.timeline} />}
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
                        {t(
                            project.featuredReview
                                ? 'site.portfolio.more_reviews'
                                : 'site.portfolio.reviews',
                        )}
                    </Heading>
                    <ul className="mt-8 grid gap-6 md:grid-cols-2">
                        {project.testimonials.map((review) => (
                            <li key={review.body} className="flex">
                                <ReviewCard review={review} />
                            </li>
                        ))}
                    </ul>
                </Section>
            )}

            {project.similar && (
                <CtaBandSection
                    section={{ type: 'cta_band', ...project.similar }}
                />
            )}
        </>
    );
}

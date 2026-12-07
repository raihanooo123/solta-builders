import { Link } from '@inertiajs/react';
import { ArrowRight, Calculator, Info, Printer } from 'lucide-react';
import { GuideCard } from '@/components/guides/guide-card';
import { Breadcrumbs } from '@/components/site/breadcrumbs';
import { Heading } from '@/components/site/heading';
import { PageMeta } from '@/components/site/page-meta';
import { Prose } from '@/components/site/prose';
import { ResponsiveImage } from '@/components/site/responsive-image';
import { Section } from '@/components/site/section';
import { SectionHeader } from '@/components/site/section-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import type { GuidePageData, SeoData } from '@/generated/types';
import { useTranslations } from '@/lib/i18n';

/**
 * A cost or planning guide. `bodyHtml` is rendered from Markdown on the
 * server with raw HTML stripped and unsafe links removed, so it is safe to
 * insert. Cost guides carry today's estimator rates; planning guides carry
 * the planning disclaimer. FAQs are always open so they print.
 */
export default function GuideShow({
    guide,
    seo,
}: {
    guide: GuidePageData;
    seo: SeoData;
}) {
    const t = useTranslations();
    const hasAside = guide.contents.length > 0 || guide.costs.length > 0;

    return (
        <>
            <PageMeta seo={seo} />
            <Section
                tone="paper"
                spacing="compact"
                aria-labelledby="guide-title"
                className="print:py-0"
            >
                <article>
                    <header className="flex max-w-3xl flex-col gap-4">
                        <Breadcrumbs
                            items={guide.breadcrumbs}
                            className="print:hidden"
                        />
                        <Badge variant="gold">{guide.typeLabel}</Badge>
                        <Heading as="h1" id="guide-title">
                            {guide.title}
                        </Heading>
                        {guide.summary && (
                            <p className="text-lead text-muted-foreground">
                                {guide.summary}
                            </p>
                        )}
                        <p className="flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-muted-foreground">
                            <span>{guide.readingTime}</span>
                            {guide.lastReviewed && guide.lastReviewedIso && (
                                <>
                                    <span aria-hidden>·</span>
                                    <time dateTime={guide.lastReviewedIso}>
                                        {t('site.guides.last_reviewed', {
                                            date: guide.lastReviewed,
                                        })}
                                    </time>
                                </>
                            )}
                            {guide.author && (
                                <>
                                    <span aria-hidden>·</span>
                                    <span>{guide.author}</span>
                                </>
                            )}
                        </p>
                        <div className="print:hidden">
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                onClick={() => window.print()}
                            >
                                <Printer aria-hidden className="size-4" />
                                {t('site.guides.print')}
                            </Button>
                        </div>
                        {guide.image && (
                            <figure className="mt-4 flex flex-col gap-2 print:hidden">
                                <div className="overflow-hidden rounded-sm">
                                    <ResponsiveImage
                                        image={guide.image}
                                        priority
                                        className="aspect-[16/9] w-full object-cover"
                                    />
                                </div>
                                {guide.imageCaption && (
                                    <figcaption className="text-sm text-muted-foreground">
                                        {guide.imageCaption}
                                    </figcaption>
                                )}
                            </figure>
                        )}
                    </header>

                    <div className="mt-10 grid gap-10 lg:grid-cols-12 print:block">
                        {hasAside && (
                            <aside className="flex flex-col gap-6 lg:order-last lg:col-span-4">
                                {guide.contents.length > 0 && (
                                    <nav
                                        aria-labelledby="guide-contents"
                                        className="rounded-sm border bg-white p-5 print:hidden"
                                    >
                                        <h2
                                            id="guide-contents"
                                            className="mb-3 font-heading text-h4 font-semibold text-heading"
                                        >
                                            {t('site.guides.contents')}
                                        </h2>
                                        <ol className="flex flex-col gap-1">
                                            {guide.contents.map((item) => (
                                                <li key={item.id}>
                                                    <a
                                                        href={`#${item.id}`}
                                                        className="inline-flex min-h-6 items-center rounded-sm py-1 text-link underline-offset-4 hover:underline"
                                                    >
                                                        {item.text}
                                                    </a>
                                                </li>
                                            ))}
                                        </ol>
                                    </nav>
                                )}
                                {guide.costs.length > 0 && (
                                    <section
                                        aria-labelledby="guide-costs"
                                        className="rounded-sm border-2 border-gold-500 bg-white p-5 print:mb-8 print:break-inside-avoid"
                                    >
                                        <h2
                                            id="guide-costs"
                                            className="font-heading text-h4 font-semibold text-heading"
                                        >
                                            {t('site.guides.cost.heading')}
                                        </h2>
                                        <p className="mt-1 text-sm text-muted-foreground">
                                            {t('site.guides.cost.intro')}
                                        </p>
                                        <dl className="mt-4 flex flex-col gap-4">
                                            {guide.costs.map((cost) => (
                                                <div
                                                    key={cost.service}
                                                    className="flex flex-col gap-1 border-t pt-3"
                                                >
                                                    <dt className="font-semibold text-heading">
                                                        {cost.service}
                                                    </dt>
                                                    <dd className="font-heading text-xl font-bold text-heading tabular-nums">
                                                        {cost.display}
                                                    </dd>
                                                    {cost.note && (
                                                        <dd className="text-sm text-muted-foreground">
                                                            {cost.note}
                                                        </dd>
                                                    )}
                                                    <dd className="print:hidden">
                                                        <Link
                                                            href={
                                                                cost.estimateHref
                                                            }
                                                            className="inline-flex min-h-11 items-center gap-2 text-link underline underline-offset-4"
                                                        >
                                                            <Calculator
                                                                aria-hidden
                                                                className="size-4"
                                                            />
                                                            {t(
                                                                'site.guides.cost.estimate',
                                                            )}
                                                        </Link>
                                                    </dd>
                                                </div>
                                            ))}
                                        </dl>
                                        {guide.costNote && (
                                            <p className="mt-4 border-t pt-3 text-sm text-muted-foreground">
                                                {guide.costNote}
                                            </p>
                                        )}
                                    </section>
                                )}
                            </aside>
                        )}

                        <div className="flex flex-col gap-8 lg:col-span-8">
                            {guide.disclaimer && (
                                <div
                                    role="note"
                                    className="flex gap-3 rounded-sm border-l-4 border-gold-500 bg-white p-4 print:break-inside-avoid"
                                >
                                    <Info
                                        aria-hidden
                                        className="mt-0.5 size-5 shrink-0 text-accent-text"
                                    />
                                    <p>
                                        <strong className="text-heading">
                                            {t('site.guides.disclaimer_label')}:
                                        </strong>{' '}
                                        {guide.disclaimer}
                                    </p>
                                </div>
                            )}
                            {guide.bodyHtml && (
                                <Prose
                                    html={guide.bodyHtml}
                                    className="print:max-w-none [&_h2]:scroll-mt-24"
                                />
                            )}

                            {guide.faqs.length > 0 && (
                                <section
                                    aria-labelledby="guide-faqs"
                                    className="border-t pt-8"
                                >
                                    <h2
                                        id="guide-faqs"
                                        className="font-heading text-h3 font-bold text-heading"
                                    >
                                        {t('site.guides.faqs')}
                                    </h2>
                                    <dl className="mt-6 flex flex-col gap-6">
                                        {guide.faqs.map((faq) => (
                                            <div
                                                key={faq.question}
                                                className="print:break-inside-avoid"
                                            >
                                                <dt className="font-heading text-lg font-semibold text-heading">
                                                    {faq.question}
                                                </dt>
                                                {faq.answer
                                                    .split(/\n{2,}/)
                                                    .map((paragraph) => (
                                                        <dd
                                                            key={paragraph}
                                                            className="mt-2 max-w-[65ch] text-muted-foreground"
                                                        >
                                                            {paragraph}
                                                        </dd>
                                                    ))}
                                            </div>
                                        ))}
                                    </dl>
                                </section>
                            )}

                            {guide.services.length > 0 && (
                                <section
                                    aria-labelledby="guide-services"
                                    className="border-t pt-8 print:hidden"
                                >
                                    <h2
                                        id="guide-services"
                                        className="font-heading text-h4 font-semibold text-heading"
                                    >
                                        {t('site.guides.services')}
                                    </h2>
                                    <ul className="mt-3 flex flex-wrap gap-x-6 gap-y-1">
                                        {guide.services.map((service) => (
                                            <li key={service.href}>
                                                <Link
                                                    href={service.href}
                                                    className="inline-flex min-h-11 items-center gap-2 text-link underline underline-offset-4"
                                                >
                                                    {service.label}
                                                    <ArrowRight
                                                        aria-hidden
                                                        className="size-4"
                                                    />
                                                </Link>
                                            </li>
                                        ))}
                                    </ul>
                                </section>
                            )}

                            <div className="print:hidden">
                                <Button asChild size="lg">
                                    <Link href={guide.cta.href}>
                                        {guide.cta.label}
                                    </Link>
                                </Button>
                            </div>
                        </div>
                    </div>
                </article>
            </Section>

            {guide.related.length > 0 && (
                <Section
                    tone="sunken"
                    aria-labelledby="guide-related"
                    className="print:hidden"
                >
                    <SectionHeader
                        id="guide-related"
                        title={t('site.guides.related')}
                    />
                    <ul className="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                        {guide.related.map((related) => (
                            <li key={related.href} className="flex">
                                <GuideCard guide={related} />
                            </li>
                        ))}
                    </ul>
                </Section>
            )}
        </>
    );
}

import { Breadcrumbs } from '@/components/site/breadcrumbs';
import { Heading } from '@/components/site/heading';
import { TeamSection } from '@/components/sections/team-section';
import { PageMeta } from '@/components/site/page-meta';
import { Prose } from '@/components/site/prose';
import { ResponsiveImage } from '@/components/site/responsive-image';
import { Section } from '@/components/site/section';
import type { ContentPageData, SeoData } from '@/generated/types';
import { useTranslations } from '@/lib/i18n';

/**
 * Legal and content pages (privacy notice, terms, About). The wording comes
 * from the admin; `bodyHtml` is rendered from Markdown on the server with raw
 * HTML stripped and unsafe links removed, so it is safe to insert.
 */
export default function ContentPage({
    page,
    seo,
}: {
    page: ContentPageData;
    seo: SeoData;
}) {
    const t = useTranslations();

    return (
        <>
            <PageMeta seo={seo} />
            <Section
                tone="paper"
                spacing="compact"
                aria-labelledby="page-title"
                className="print:py-0"
            >
                <div className="flex max-w-3xl flex-col gap-4">
                    <Breadcrumbs
                        items={page.breadcrumbs}
                        className="print:hidden"
                    />
                    <Heading as="h1" id="page-title">
                        {page.title}
                    </Heading>
                    {page.summary && (
                        <p className="text-lead text-muted-foreground">
                            {page.summary}
                        </p>
                    )}
                    {page.lastReviewed && page.lastReviewedIso && (
                        <p className="text-sm text-muted-foreground">
                            <time dateTime={page.lastReviewedIso}>
                                {t('site.pages.last_reviewed', {
                                    date: page.lastReviewed,
                                })}
                            </time>
                        </p>
                    )}
                    {page.image && (
                        <div className="mt-4 overflow-hidden rounded-sm print:hidden">
                            <ResponsiveImage
                                image={page.image}
                                priority
                                className="aspect-[16/9] w-full object-cover"
                            />
                        </div>
                    )}
                </div>

                <div className="mt-10 grid gap-10 lg:grid-cols-12">
                    {page.contents.length > 0 && (
                        <nav
                            aria-labelledby="page-contents"
                            className="lg:order-last lg:col-span-4"
                        >
                            <div className="rounded-sm border bg-white p-5 lg:sticky lg:top-24 print:border-0 print:p-0">
                                <h2
                                    id="page-contents"
                                    className="mb-3 font-heading text-h4 font-semibold text-heading"
                                >
                                    {t('site.pages.contents')}
                                </h2>
                                <ol className="flex flex-col gap-1">
                                    {page.contents.map((item) => (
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
                            </div>
                        </nav>
                    )}
                    <div className="lg:col-span-8">
                        {page.bodyHtml ? (
                            <Prose
                                html={page.bodyHtml}
                                className="print:max-w-none [&_h2]:scroll-mt-24"
                            />
                        ) : (
                            <p className="text-muted-foreground">
                                {t('site.pages.empty')}
                            </p>
                        )}
                    </div>
                </div>
            </Section>
            {page.team && <TeamSection section={page.team} />}
        </>
    );
}

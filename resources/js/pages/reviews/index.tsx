import { Link } from "@inertiajs/react";
import { ChevronLeft, ChevronRight } from "lucide-react";
import { ReviewCard } from "@/components/reviews/review-card";
import { ReviewFilters } from "@/components/reviews/review-filters";
import { ReviewSummary } from "@/components/reviews/review-summary";
import { PageSections } from "@/components/sections/page-sections";
import { PageMeta } from "@/components/site/page-meta";
import { Prose } from "@/components/site/prose";
import { Section } from "@/components/site/section";
import { SectionHeader } from "@/components/site/section-header";
import type { ReviewWallData, SeoData } from "@/generated/types";
import { useTranslations } from "@/lib/i18n";
import type { HomeSection } from "@/types/home";

/**
 * /reviews: hero, then the rating summary, filters and the review wall
 * (newest first, paged), "How we collect reviews", then the call to action.
 */
export default function ReviewsIndex({
    sections,
    wall,
    seo,
}: {
    sections: HomeSection[];
    wall: ReviewWallData;
    seo: SeoData;
}) {
    const t = useTranslations();
    const [hero, ...rest] = sections;
    const filtered = wall.service || wall.rating || wall.source;

    return (
        <>
            <PageMeta seo={seo} />
            {hero && <PageSections sections={[hero]} />}

            <Section tone="paper" aria-labelledby="reviews-heading">
                <ReviewSummary wall={wall} />

                <div className="mt-section-sm flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
                    <SectionHeader
                        id="reviews-heading"
                        eyebrow={wall.eyebrow}
                        title={wall.heading}
                        intro={wall.intro}
                    />
                    <ReviewFilters wall={wall} />
                </div>
                <p role="status" className="mt-6 text-sm text-muted-foreground">
                    {(filtered || wall.reviews.length === 0) &&
                        wall.resultsLabel}
                </p>

                <ul className="mt-6 grid items-start gap-6 [view-transition-name:review-wall] md:grid-cols-2 lg:grid-cols-3">
                    {wall.reviews.map((review, index) => (
                        <li key={`${wall.page}-${index}`} className="flex">
                            <ReviewCard review={review} />
                        </li>
                    ))}
                </ul>

                {wall.lastPage > 1 && (
                    <nav
                        aria-label={t("site.reviews.pagination")}
                        className="mt-10 flex flex-wrap items-center justify-between gap-4 border-t pt-6"
                    >
                        {wall.previousHref ? (
                            <Link
                                href={wall.previousHref}
                                rel="prev"
                                preserveScroll={false}
                                className="inline-flex min-h-11 items-center gap-1 font-semibold text-link underline underline-offset-4"
                            >
                                <ChevronLeft aria-hidden className="size-4" />
                                {t("site.reviews.previous")}
                            </Link>
                        ) : (
                            <span />
                        )}
                        <p className="text-sm text-muted-foreground">
                            {t("site.reviews.page", {
                                page: wall.page,
                                total: wall.lastPage,
                            })}
                        </p>
                        {wall.nextHref ? (
                            <Link
                                href={wall.nextHref}
                                rel="next"
                                className="inline-flex min-h-11 items-center gap-1 font-semibold text-link underline underline-offset-4"
                            >
                                {t("site.reviews.next")}
                                <ChevronRight aria-hidden className="size-4" />
                            </Link>
                        ) : (
                            <span />
                        )}
                    </nav>
                )}
            </Section>

            {wall.policyHtml && (
                <Section
                    tone="sunken"
                    spacing="compact"
                    aria-labelledby="review-policy-heading"
                >
                    <h2
                        id="review-policy-heading"
                        className="font-heading text-h3 font-bold text-heading"
                    >
                        {t("site.reviews.policy")}
                    </h2>
                    <Prose html={wall.policyHtml} className="mt-4" />
                </Section>
            )}

            <PageSections sections={rest} />
        </>
    );
}

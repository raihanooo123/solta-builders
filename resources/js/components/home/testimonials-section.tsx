import { Section } from '@/components/site/section';
import { SectionHeader } from '@/components/site/section-header';
import { StarRating } from '@/components/site/star-rating';
import { SmartLink } from '@/components/site/layout/smart-link';
import type { TestimonialsSectionData } from '@/generated/types';
import { useTranslations } from '@/lib/i18n';

/** Published reviews only, each with its source and date. */
export function TestimonialsSection({
    section,
}: {
    section: TestimonialsSectionData;
}) {
    const t = useTranslations();

    return (
        <Section tone="sunken" aria-labelledby="testimonials-heading">
            <SectionHeader
                id="testimonials-heading"
                eyebrow={section.eyebrow}
                title={section.heading}
                intro={section.intro}
            />
            <ul className="mt-12 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                {section.testimonials.map((testimonial, index) => (
                    <li key={index} className="flex">
                        <figure className="flex w-full flex-col gap-4 rounded-sm border bg-white p-6">
                            {testimonial.rating !== null && (
                                <StarRating
                                    value={testimonial.rating}
                                    size="sm"
                                />
                            )}
                            <blockquote className="flex-1 text-pretty text-foreground">
                                <p>“{testimonial.body}”</p>
                            </blockquote>
                            <figcaption className="flex flex-col gap-0.5 border-t pt-4 text-sm">
                                <span className="font-semibold text-heading">
                                    {testimonial.authorName}
                                    {testimonial.authorLocation && (
                                        <span className="font-normal text-muted-foreground">
                                            {', '}
                                            {testimonial.authorLocation}
                                        </span>
                                    )}
                                </span>
                                {(testimonial.sourceLabel ||
                                    testimonial.reviewedOn) && (
                                    <span className="text-muted-foreground">
                                        {testimonial.sourceLabel &&
                                            (testimonial.sourceUrl ? (
                                                <SmartLink
                                                    href={testimonial.sourceUrl}
                                                    isExternal
                                                    className="text-link underline underline-offset-4"
                                                >
                                                    {t(
                                                        'site.home.review_source',
                                                        {
                                                            source: testimonial.sourceLabel,
                                                        },
                                                    )}
                                                </SmartLink>
                                            ) : (
                                                t('site.home.review_source', {
                                                    source: testimonial.sourceLabel,
                                                })
                                            ))}
                                        {testimonial.sourceLabel &&
                                            testimonial.reviewedOn &&
                                            ' · '}
                                        {testimonial.reviewedOn &&
                                            t('site.home.reviewed', {
                                                date: testimonial.reviewedOn,
                                            })}
                                    </span>
                                )}
                            </figcaption>
                        </figure>
                    </li>
                ))}
            </ul>
        </Section>
    );
}

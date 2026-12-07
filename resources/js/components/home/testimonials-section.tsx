import { ArrowRight } from 'lucide-react';
import { ReviewCard } from '@/components/reviews/review-card';
import { SmartLink } from '@/components/site/layout/smart-link';
import { Section } from '@/components/site/section';
import { SectionHeader } from '@/components/site/section-header';
import type { TestimonialsSectionData } from '@/generated/types';
import { useTranslations } from '@/lib/i18n';

/** Published reviews only, each with its source and date; links to /reviews once it exists. */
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
                        <ReviewCard review={testimonial} />
                    </li>
                ))}
            </ul>
            {section.allReviewsHref && (
                <p className="mt-10">
                    <SmartLink
                        href={section.allReviewsHref}
                        className="inline-flex min-h-11 items-center gap-2 font-semibold text-link underline underline-offset-4"
                    >
                        {t('site.home.all_reviews')}
                        <ArrowRight aria-hidden className="size-4" />
                    </SmartLink>
                </p>
            )}
        </Section>
    );
}

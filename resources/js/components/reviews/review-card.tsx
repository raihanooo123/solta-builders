import { usePage } from '@inertiajs/react';
import { BadgeCheck } from 'lucide-react';
import { Gallery } from '@/components/portfolio/gallery';
import { SmartLink } from '@/components/site/layout/smart-link';
import { StarRating } from '@/components/site/star-rating';
import { Badge } from '@/components/ui/badge';
import type { TestimonialCardData } from '@/generated/types';
import { useTranslations } from '@/lib/i18n';
import { cn } from '@/lib/utils';

/**
 * One published review: rating, the customer's own words, who and when,
 * where it was published (linked to the original), the "Verified customer"
 * mark for reviews sent through a personal invite link, any public reply
 * from the company and, on /reviews, the customer's approved photos.
 */
export function ReviewCard({
    review,
    className,
}: {
    review: TestimonialCardData;
    className?: string;
}) {
    const t = useTranslations();
    const { company } = usePage().props;

    return (
        <figure
            className={cn(
                'flex w-full flex-col gap-4 rounded-sm border bg-white p-6',
                className,
            )}
        >
            <div className="flex flex-wrap items-center justify-between gap-2">
                {review.rating !== null && (
                    <StarRating value={review.rating} size="sm" />
                )}
                {review.verified && (
                    <Badge
                        variant="emerald"
                        title={t('site.reviews.verified_hint')}
                    >
                        <BadgeCheck aria-hidden />
                        {t('site.reviews.verified')}
                    </Badge>
                )}
            </div>
            <blockquote className="flex-1 text-pretty whitespace-pre-line text-foreground">
                <p>“{review.body}”</p>
            </blockquote>
            {review.photos.length > 0 && (
                <div
                    role="group"
                    aria-label={t('site.reviews.photos', {
                        name: review.authorName,
                    })}
                >
                    <Gallery images={review.photos} />
                </div>
            )}
            <figcaption className="flex flex-col gap-0.5 border-t pt-4 text-sm">
                <span className="font-semibold text-heading">
                    {review.authorName}
                    {review.authorLocation && (
                        <span className="font-normal text-muted-foreground">
                            {', '}
                            {review.authorLocation}
                        </span>
                    )}
                </span>
                {review.serviceName && (
                    <span className="text-muted-foreground">
                        {t('site.reviews.service', {
                            service: review.serviceName,
                        })}
                    </span>
                )}
                {(review.sourceLabel || review.reviewedOn) && (
                    <span className="text-muted-foreground">
                        {review.sourceLabel &&
                            (review.sourceUrl ? (
                                <SmartLink
                                    href={review.sourceUrl}
                                    isExternal
                                    className="text-link underline underline-offset-4"
                                >
                                    {t('site.home.review_source', {
                                        source: review.sourceLabel,
                                    })}
                                </SmartLink>
                            ) : (
                                t('site.home.review_source', {
                                    source: review.sourceLabel,
                                })
                            ))}
                        {review.sourceLabel && review.reviewedOn && ' · '}
                        {review.reviewedOn &&
                            t('site.home.reviewed', {
                                date: review.reviewedOn,
                            })}
                    </span>
                )}
            </figcaption>
            {review.ownerResponse && (
                <div className="rounded-sm border-l-4 border-gold-500 bg-paper p-4 text-sm">
                    <p className="font-semibold text-heading">
                        {t('site.reviews.owner_response', {
                            company: company.tradingName,
                        })}
                    </p>
                    <p className="mt-1 whitespace-pre-line text-foreground">
                        {review.ownerResponse}
                    </p>
                </div>
            )}
        </figure>
    );
}

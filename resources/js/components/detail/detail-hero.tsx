import { Link } from '@inertiajs/react';
import { Phone } from 'lucide-react';
import { BlueprintDetail } from '@/components/site/blueprint-detail';
import { Breadcrumbs } from '@/components/site/breadcrumbs';
import { Container } from '@/components/site/container';
import { Eyebrow } from '@/components/site/eyebrow';
import { Heading } from '@/components/site/heading';
import { ResponsiveImage } from '@/components/site/responsive-image';
import { Section } from '@/components/site/section';
import { Button } from '@/components/ui/button';
import type { ServiceHeroData } from '@/generated/types';
import { useTranslations } from '@/lib/i18n';
import { cn } from '@/lib/utils';

/**
 * Hero for service and area pages.
 *
 * With an image: on large screens a full-bleed split, the photo filling the
 * right half to the viewport edge for the full hero height, blended into the
 * emerald by a gradient, with a gold rule and crosshair at the seam. Below
 * that, the photo runs full width at 16:9 above the text, on a gold rule.
 * Fixed aspect ratios and an absolutely positioned desktop image mean no
 * layout shift; the image keeps its preload and fetchpriority (LCP).
 *
 * The image has descriptive alt text and an optional caption from the admin.
 * Neither presents the work as ours unless it is flagged as our own work
 * (enforced on the server, where a non-compliant image is not sent at all).
 */
export function DetailHero({ hero }: { hero: ServiceHeroData }) {
    const t = useTranslations();
    const image = hero.image;

    return (
        <Section
            tone="emerald"
            spacing="none"
            bleed
            aria-labelledby="detail-heading"
            className="overflow-hidden"
        >
            <div aria-hidden className="absolute inset-0 -z-10 bg-blueprint" />
            {!image && (
                <BlueprintDetail
                    variant="arc"
                    className="absolute -right-20 -bottom-20 -z-10 hidden size-96 opacity-70 lg:block"
                />
            )}

            {image && (
                <figure className="relative border-b-2 border-gold-500 lg:absolute lg:inset-y-0 lg:right-0 lg:w-1/2 lg:border-b-0">
                    <div className="relative aspect-video overflow-hidden lg:aspect-auto lg:h-full">
                        <ResponsiveImage
                            image={image}
                            priority
                            className="absolute inset-0 size-full object-cover motion-safe:animate-hero-settle"
                        />
                        {/* Blend into the text side (large screens). */}
                        <div
                            aria-hidden
                            className="absolute inset-y-0 left-0 hidden w-2/5 bg-linear-to-r from-emerald-800 via-emerald-800/45 to-transparent lg:block"
                        />
                        {/* Load-in veil: fades out; the image stays opaque underneath. */}
                        <div
                            aria-hidden
                            className="pointer-events-none absolute inset-0 bg-emerald-800 opacity-0 motion-safe:animate-hero-veil"
                        />
                    </div>
                    {/* Seam: thin gold rule with the logo's crosshair. */}
                    <div
                        aria-hidden
                        className="absolute inset-y-0 left-0 hidden w-px bg-gold-500/80 lg:block"
                    />
                    <BlueprintDetail
                        variant="crosshair"
                        className="absolute top-1/2 left-0 hidden size-12 -translate-x-1/2 -translate-y-1/2 lg:block"
                    />
                    {hero.caption && (
                        <figcaption className="px-4 pt-3 text-sm text-muted-foreground sm:px-6 lg:absolute lg:right-0 lg:bottom-0 lg:max-w-[80%] lg:bg-charcoal-950/75 lg:px-4 lg:py-2 lg:text-white">
                            {hero.caption}
                        </figcaption>
                    )}
                </figure>
            )}

            <Container
                className={cn(
                    'grid py-12 sm:py-16 lg:grid-cols-12 lg:py-20',
                    image && 'lg:min-h-[34rem] lg:items-center',
                )}
            >
                <div className="flex flex-col gap-5 lg:col-span-6 lg:pr-10">
                    <Breadcrumbs items={hero.breadcrumbs} />
                    {hero.eyebrow && <Eyebrow>{hero.eyebrow}</Eyebrow>}
                    <Heading
                        as="h1"
                        id="detail-heading"
                        size="h1"
                        className="text-balance"
                    >
                        {hero.heading}
                    </Heading>
                    {hero.intro && (
                        <p className="max-w-[56ch] text-lead text-pretty text-muted-foreground">
                            {hero.intro}
                        </p>
                    )}
                    <div className="flex flex-wrap gap-3 pt-2">
                        <Button asChild size="xl">
                            <Link href={hero.cta.href}>{hero.cta.label}</Link>
                        </Button>
                        {hero.phone && (
                            <Button asChild size="xl" variant="outline">
                                <a
                                    href={hero.phone.href}
                                    aria-label={t('site.home.call', {
                                        phone: hero.phone.label,
                                    })}
                                >
                                    <Phone aria-hidden />
                                    <span className="tabular-nums">
                                        {hero.phone.label}
                                    </span>
                                </a>
                            </Button>
                        )}
                    </div>
                </div>
            </Container>
        </Section>
    );
}

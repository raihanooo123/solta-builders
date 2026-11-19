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

/**
 * The image has descriptive alt text and an optional caption from the admin.
 * Neither presents the work as ours unless it is flagged as our own work
 * (enforced on the server, where a non-compliant image is not sent at all).
 */
export function ServiceHero({ hero }: { hero: ServiceHeroData }) {
    const t = useTranslations();

    return (
        <Section
            tone="emerald"
            spacing="none"
            bleed
            aria-labelledby="service-heading"
            className="overflow-hidden"
        >
            <div aria-hidden className="absolute inset-0 -z-10 bg-blueprint" />
            {!hero.image && (
                <BlueprintDetail
                    variant="arc"
                    className="absolute -right-20 -bottom-20 -z-10 hidden size-96 opacity-70 lg:block"
                />
            )}
            <Container className="grid gap-10 py-12 sm:py-16 lg:grid-cols-12 lg:items-center lg:gap-12 lg:py-20">
                <div className="flex flex-col gap-5 lg:col-span-6">
                    <Breadcrumbs items={hero.breadcrumbs} />
                    {hero.eyebrow && <Eyebrow>{hero.eyebrow}</Eyebrow>}
                    <Heading
                        as="h1"
                        id="service-heading"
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
                {hero.image && (
                    <figure className="lg:col-span-6">
                        <div className="overflow-hidden rounded-sm border-4 border-white/90 shadow-xl">
                            <ResponsiveImage
                                image={hero.image}
                                priority
                                sizes="(min-width: 1024px) 50vw, 100vw"
                                className="aspect-[4/3] w-full object-cover"
                            />
                        </div>
                        {hero.caption && (
                            <figcaption className="mt-3 text-sm text-muted-foreground">
                                {hero.caption}
                            </figcaption>
                        )}
                    </figure>
                )}
            </Container>
        </Section>
    );
}

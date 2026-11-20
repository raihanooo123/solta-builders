import { Link } from '@inertiajs/react';
import { Phone } from 'lucide-react';
import { useId } from 'react';
import { PostcodeChecker } from '@/components/quote/postcode-checker';
import { BlueprintDetail } from '@/components/site/blueprint-detail';
import { Breadcrumbs } from '@/components/site/breadcrumbs';
import { Container } from '@/components/site/container';
import { Eyebrow } from '@/components/site/eyebrow';
import { Heading } from '@/components/site/heading';
import { ResponsiveImage } from '@/components/site/responsive-image';
import { Section } from '@/components/site/section';
import { ToneProvider } from '@/components/site/tone';
import { Button } from '@/components/ui/button';
import type { HeroSectionData } from '@/generated/types';
import { useTranslations } from '@/lib/i18n';
import { cn } from '@/lib/utils';

/**
 * Works without photography: gold blueprint grid and setting-out marks on
 * emerald or paper. An optional background image is decorative only (empty
 * alt, never captioned as our work) under an overlay strong enough that text
 * passes contrast even over pure white or black pixels. It loads in like the
 * service hero (settle and fading veil) and sits on a thin gold rule.
 */
export function HeroSection({ section }: { section: HeroSectionData }) {
    const t = useTranslations();
    const tone = section.tone === 'paper' ? 'paper' : 'emerald';
    const dark = tone === 'emerald';

    return (
        <Section
            tone={tone}
            spacing="none"
            bleed
            aria-labelledby="hero-heading"
            className={cn(
                'overflow-hidden',
                section.background && 'border-b-2 border-gold-500',
            )}
        >
            {section.background && (
                <>
                    <ResponsiveImage
                        image={section.background}
                        alt=""
                        priority
                        sizes="100vw"
                        className="absolute inset-0 -z-20 size-full object-cover motion-safe:animate-hero-settle"
                    />
                    {/* Load-in veil: fades out; the image stays opaque underneath (LCP). */}
                    <div
                        aria-hidden
                        className={cn(
                            'pointer-events-none absolute inset-0 -z-10 opacity-0 motion-safe:animate-hero-veil',
                            dark ? 'bg-emerald-950' : 'bg-paper',
                        )}
                    />
                    <div
                        aria-hidden
                        className={cn(
                            'absolute inset-0 -z-10',
                            dark
                                ? 'bg-emerald-950/90 lg:bg-transparent lg:bg-linear-to-r lg:from-emerald-950/90 lg:from-60% lg:to-emerald-950/60'
                                : 'bg-paper/90 lg:bg-transparent lg:bg-linear-to-r lg:from-paper/90 lg:from-60% lg:to-paper/60',
                        )}
                    />
                </>
            )}
            <div aria-hidden className="absolute inset-0 -z-10 bg-blueprint" />
            <BlueprintDetail
                variant="arc"
                className="absolute -right-24 -bottom-24 -z-10 hidden size-[34rem] opacity-70 lg:block"
            />
            <BlueprintDetail
                variant="crosshair"
                className="absolute top-12 right-[8%] -z-10 hidden size-28 lg:block"
            />

            <Container className="grid gap-10 py-14 sm:py-20 lg:grid-cols-12 lg:items-center lg:gap-12 lg:py-28">
                <div className="flex flex-col gap-6 lg:col-span-7">
                    <Breadcrumbs items={section.breadcrumbs} />
                    {section.eyebrow && <Eyebrow>{section.eyebrow}</Eyebrow>}
                    <Heading
                        as="h1"
                        id="hero-heading"
                        size="display"
                        uppercase={false}
                        className="text-balance"
                    >
                        {section.heading}
                    </Heading>
                    {section.intro && (
                        <p className="max-w-[56ch] text-lead text-pretty text-muted-foreground">
                            {section.intro}
                        </p>
                    )}
                    <div className="flex flex-wrap gap-3 pt-2">
                        <Button asChild size="xl">
                            <Link href={section.cta.href}>
                                {section.cta.label}
                            </Link>
                        </Button>
                        {section.phone && (
                            <Button asChild size="xl" variant="outline">
                                <a
                                    href={section.phone.href}
                                    aria-label={t('site.home.call', {
                                        phone: section.phone.label,
                                    })}
                                >
                                    <Phone aria-hidden />
                                    <span className="tabular-nums">
                                        {section.phone.label}
                                    </span>
                                </a>
                            </Button>
                        )}
                    </div>
                </div>

                {section.teaserHeading && section.teaserAction && (
                    <div className="lg:col-span-5 lg:justify-self-end">
                        <PostcodeTeaser
                            heading={section.teaserHeading}
                            action={section.teaserAction}
                        />
                    </div>
                )}
            </Container>
        </Section>
    );
}

/**
 * The postcode checker: shows the coverage result in place, then links on to
 * the quote form. Without JavaScript it opens the quote form with the postcode.
 */
function PostcodeTeaser({
    heading,
    action,
}: {
    heading: string;
    action: string;
}) {
    const t = useTranslations();
    const headingId = useId();

    return (
        <ToneProvider value="white">
            <section
                aria-labelledby={headingId}
                className="tone-white w-full max-w-md rounded-sm border-t-4 border-gold-500 p-6 shadow-xl sm:p-8"
            >
                <h2
                    id={headingId}
                    className="mb-5 font-heading text-h3 font-bold text-heading"
                >
                    {heading}
                </h2>
                <PostcodeChecker
                    action={action}
                    label={t('site.home.postcode_label')}
                    hint={t('site.home.postcode_hint')}
                />
            </section>
        </ToneProvider>
    );
}

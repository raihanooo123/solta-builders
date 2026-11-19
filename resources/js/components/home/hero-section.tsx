import { Link, router } from '@inertiajs/react';
import { Phone } from 'lucide-react';
import { useId } from 'react';
import type { FormEvent } from 'react';
import { BlueprintDetail } from '@/components/site/blueprint-detail';
import { Breadcrumbs } from '@/components/site/breadcrumbs';
import { Container } from '@/components/site/container';
import { Eyebrow } from '@/components/site/eyebrow';
import { Heading } from '@/components/site/heading';
import { ResponsiveImage } from '@/components/site/responsive-image';
import { Section } from '@/components/site/section';
import { ToneProvider } from '@/components/site/tone';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { HeroSectionData } from '@/generated/types';
import { useTranslations } from '@/lib/i18n';
import { cn } from '@/lib/utils';

/**
 * Works without photography: gold blueprint grid and setting-out marks on
 * emerald or paper. An optional background image is decorative only (empty
 * alt, never captioned as our work) under an overlay strong enough that text
 * passes contrast even over pure white or black pixels.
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
            className="overflow-hidden"
        >
            {section.background && (
                <>
                    <ResponsiveImage
                        image={section.background}
                        alt=""
                        priority
                        sizes="100vw"
                        className="absolute inset-0 -z-20 size-full object-cover"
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
 * Sends the postcode to the quote page for now; the real coverage check
 * arrives in build step 7. Works as a plain GET form without JavaScript.
 */
function PostcodeTeaser({
    heading,
    action,
}: {
    heading: string;
    action: string;
}) {
    const t = useTranslations();
    const inputId = useId();
    const hintId = useId();
    const headingId = useId();

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        const value = new FormData(event.currentTarget).get('postcode');
        const postcode = typeof value === 'string' ? value.trim() : '';
        router.get(action, postcode ? { postcode } : {});
    };

    return (
        <ToneProvider value="white">
            <form
                action={action}
                method="get"
                onSubmit={submit}
                aria-labelledby={headingId}
                className="tone-white w-full max-w-md rounded-sm border-t-4 border-gold-500 p-6 shadow-xl sm:p-8"
            >
                <h2
                    id={headingId}
                    className="font-heading text-h3 font-bold text-heading"
                >
                    {heading}
                </h2>
                <div className="mt-5 flex flex-col gap-2">
                    <Label htmlFor={inputId}>
                        {t('site.home.postcode_label')}
                    </Label>
                    <p id={hintId} className="text-sm text-muted-foreground">
                        {t('site.home.postcode_hint')}
                    </p>
                    <div className="flex gap-2">
                        <Input
                            id={inputId}
                            name="postcode"
                            autoComplete="postal-code"
                            autoCapitalize="characters"
                            spellCheck={false}
                            aria-describedby={hintId}
                            className="min-w-0 flex-1 uppercase placeholder:normal-case"
                        />
                        <Button type="submit" variant="secondary">
                            {t('site.home.postcode_submit')}
                        </Button>
                    </div>
                </div>
            </form>
        </ToneProvider>
    );
}

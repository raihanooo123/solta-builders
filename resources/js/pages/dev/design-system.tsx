import { Head, usePage } from '@inertiajs/react';
import { ArrowRight, Hammer, Home, Phone, Ruler } from 'lucide-react';
import { useState } from 'react';
import { BlueprintDetail } from '@/components/site/blueprint-detail';
import {
    Card,
    CardBody,
    CardFooter,
    CardLink,
    CardMedia,
} from '@/components/site/card';
import { ChoiceTile, ChoiceTileGroup } from '@/components/site/choice-tile';
import { Container } from '@/components/site/container';
import { Eyebrow } from '@/components/site/eyebrow';
import { FormField } from '@/components/site/form-field';
import { Heading } from '@/components/site/heading';
import { Logo } from '@/components/site/logo';
import { Prose } from '@/components/site/prose';
import { ResponsiveImage } from '@/components/site/responsive-image';
import { Section } from '@/components/site/section';
import { SectionHeader } from '@/components/site/section-header';
import { StarRating } from '@/components/site/star-rating';
import type { Tone } from '@/components/site/tone';
import { TrustStrip } from '@/components/site/trust-strip';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import type { ProjectType, TrustSummaryData } from '@/generated/types';
import { cn } from '@/lib/utils';

type ProjectTypeBadge = {
    type: ProjectType;
    badge: string;
    disclosure: string;
};

type Props = {
    trustSummary: TrustSummaryData;
    projectTypeBadges: ProjectTypeBadge[];
};

type HeadingOption = 'heading-condensed' | 'heading-geometric';

const tones: Tone[] = ['paper', 'sunken', 'white', 'emerald', 'charcoal'];

const swatches: { group: string; colours: [string, string][] }[] = [
    {
        group: 'Emerald',
        colours: [
            ['50', '#EEF5F2'],
            ['100', '#D5E8E0'],
            ['200', '#A9D0C0'],
            ['300', '#7DB8A2'],
            ['500', '#1F7A5C'],
            ['600', '#0B6A4E'],
            ['700', '#005C43'],
            ['800', '#004A36'],
            ['900', '#003A2B'],
            ['950', '#00271D'],
        ],
    },
    {
        group: 'Gold',
        colours: [
            ['50', '#FBF6E9'],
            ['100', '#F6EBCD'],
            ['200', '#EAD39A'],
            ['300', '#D4A63A'],
            ['500', '#B7860B'],
            ['600', '#9A7009'],
            ['700', '#7A5A07'],
            ['800', '#5E4505'],
        ],
    },
    {
        group: 'Charcoal & paper',
        colours: [
            ['paper', '#F6F4EF'],
            ['sunken', '#ECE8DF'],
            ['100', '#E6E7E9'],
            ['200', '#CFD2D5'],
            ['300', '#A3A8AE'],
            ['500', '#62676E'],
            ['600', '#4A4E54'],
            ['800', '#2B2E32'],
            ['900', '#1F2124'],
            ['950', '#151618'],
        ],
    },
    {
        group: 'Status',
        colours: [
            ['success', '#1B6F37'],
            ['warning', '#8A5A00'],
            ['danger', '#B42318'],
        ],
    },
];

export default function DesignSystem({
    trustSummary,
    projectTypeBadges,
}: Props) {
    const [headingOption, setHeadingOption] =
        useState<HeadingOption>('heading-condensed');
    const brand = usePage().props.brand;

    return (
        <div className={headingOption}>
            <Head title="Design system">
                <meta name="robots" content="noindex, nofollow" />
            </Head>

            {/* Toolbar */}
            <div className="sticky top-0 z-50 border-b bg-white/95 backdrop-blur">
                <Container className="flex flex-wrap items-center justify-between gap-3 py-3">
                    <p className="font-heading text-lg font-bold text-heading uppercase">
                        Design system{' '}
                        <span className="font-sans text-sm font-normal text-muted-foreground normal-case">
                            · local preview, sample copy
                        </span>
                    </p>
                    <fieldset className="flex items-center gap-2 text-sm">
                        <legend className="sr-only">
                            Heading font for the whole page
                        </legend>
                        <span aria-hidden className="text-muted-foreground">
                            Headings:
                        </span>
                        {(
                            [
                                ['heading-condensed', '(a) Barlow Condensed'],
                                ['heading-geometric', '(b) Montserrat'],
                            ] as const
                        ).map(([value, label]) => (
                            <label
                                key={value}
                                className={cn(
                                    'cursor-pointer rounded-sm border-2 px-3 py-1.5 font-semibold has-[:focus-visible]:outline-3 has-[:focus-visible]:outline-offset-2 has-[:focus-visible]:outline-ring',
                                    headingOption === value
                                        ? 'border-emerald-800 bg-emerald-800 text-white'
                                        : 'border-charcoal-200 bg-white text-charcoal-900',
                                )}
                            >
                                <input
                                    type="radio"
                                    name="heading-option"
                                    value={value}
                                    checked={headingOption === value}
                                    onChange={() => setHeadingOption(value)}
                                    className="sr-only"
                                />
                                {label}
                            </label>
                        ))}
                    </fieldset>
                </Container>
            </div>

            {/* 1. Heading options side by side */}
            <Section tone="white" spacing="compact" aria-labelledby="ds-type">
                <SectionHeader
                    id="ds-type"
                    eyebrow="Typography"
                    title="Heading options"
                    intro="Both use Barlow for body text. Uppercase is reserved for display sizes, eyebrows and short H1s."
                />
                <div className="mt-10 grid gap-6 lg:grid-cols-2">
                    {(
                        [
                            [
                                'heading-condensed',
                                '(a) Barlow Condensed',
                                'Narrow, signage-like. Strong contrast with the wide "BUILDERS LTD" in the logo.',
                            ],
                            [
                                'heading-geometric',
                                '(b) Montserrat',
                                'Wide geometric sans, echoing "BUILDERS LTD". Set at 80% size to balance its width.',
                            ],
                        ] as const
                    ).map(([option, name, note]) => (
                        <div
                            key={option}
                            className={cn(
                                option,
                                'flex flex-col gap-5 border bg-paper p-6',
                            )}
                        >
                            <div className="flex items-baseline justify-between gap-3 border-b pb-3">
                                <p className="font-semibold text-foreground">
                                    {name}
                                </p>
                                <p className="text-right text-sm text-muted-foreground">
                                    {note}
                                </p>
                            </div>
                            <Heading as="p" size="display">
                                Built to last
                            </Heading>
                            <Heading as="p" size="h1" uppercase>
                                Loft conversions
                            </Heading>
                            <Heading as="p" size="h1">
                                House extensions in Luton
                            </Heading>
                            <Heading as="p" size="h2">
                                Planning, building and finishing
                            </Heading>
                            <Heading as="p" size="h3">
                                Single-storey rear extensions
                            </Heading>
                            <Heading as="p" size="h4">
                                What happens at the site survey
                            </Heading>
                            <Eyebrow>
                                Covering London &amp; the Home Counties
                            </Eyebrow>
                            <p className="text-lead text-muted-foreground">
                                Lead paragraph in Barlow. We manage the whole
                                build, from groundworks to the final coat of
                                paint.
                            </p>
                            <p className="max-w-[65ch]">
                                Body text in Barlow at 16px with 1.6 line
                                height. Short paragraphs, plain British English
                                and clear next steps keep the page easy to scan
                                on a phone.
                            </p>
                            <div className="tone-emerald -mx-6 -mb-6 flex flex-col gap-4 p-6">
                                <Eyebrow>On emerald</Eyebrow>
                                <Heading as="p" size="h2">
                                    Get a free, no-obligation quote
                                </Heading>
                                <p className="text-muted-foreground">
                                    Secondary text on emerald uses emerald-100.
                                </p>
                            </div>
                        </div>
                    ))}
                </div>
            </Section>

            {/* 2. Colour */}
            <Section tone="paper" spacing="compact" aria-labelledby="ds-colour">
                <SectionHeader
                    id="ds-colour"
                    eyebrow="Colour"
                    title="Palette"
                    intro="Gold 500 is never used for text on light surfaces; gold text uses gold-700 (light) or gold-300 (dark)."
                />
                <div className="mt-10 flex flex-col gap-8">
                    {swatches.map(({ group, colours }) => (
                        <div key={group}>
                            <h3 className="mb-3 text-sm font-semibold">
                                {group}
                            </h3>
                            <ul className="grid grid-cols-3 gap-2 sm:grid-cols-5 lg:grid-cols-10">
                                {colours.map(([name, hex]) => (
                                    <li
                                        key={name}
                                        className="overflow-hidden rounded-sm border bg-white"
                                    >
                                        <span
                                            className="block h-14"
                                            style={{ backgroundColor: hex }}
                                        />
                                        <span className="block px-2 py-1.5 text-xs">
                                            <span className="block font-semibold">
                                                {name}
                                            </span>
                                            <span className="text-muted-foreground">
                                                {hex}
                                            </span>
                                        </span>
                                    </li>
                                ))}
                            </ul>
                        </div>
                    ))}
                </div>
            </Section>

            {/* 3. Every tone: text, buttons, badges, logo variants */}
            {tones.map((tone) => (
                <Section
                    key={tone}
                    tone={tone}
                    blueprint
                    aria-labelledby={`ds-tone-${tone}`}
                >
                    <BlueprintDetail className="absolute top-8 right-8 hidden size-28 lg:block" />
                    <div className="grid gap-12 lg:grid-cols-[1.2fr_1fr]">
                        <div className="flex flex-col gap-6">
                            <SectionHeader
                                id={`ds-tone-${tone}`}
                                eyebrow={`Tone: ${tone}`}
                                title="Extensions, lofts and renovations"
                                intro="Muted text for supporting detail. Every pairing on this tone meets WCAG 2.2 AA."
                            />
                            <p>
                                Body text with an{' '}
                                <a
                                    href="#ds-forms"
                                    className="text-link underline underline-offset-4 hover:decoration-2"
                                >
                                    inline link
                                </a>{' '}
                                and{' '}
                                <span className="font-semibold text-accent-text">
                                    gold accent text
                                </span>
                                .{' '}
                                <span className="text-subtle-foreground">
                                    Subtle text for captions.
                                </span>
                            </p>
                            <div className="flex flex-wrap gap-3">
                                <Button size="lg">
                                    Get a Free Quote <ArrowRight />
                                </Button>
                                <Button variant="secondary" size="lg">
                                    <Phone /> Call us
                                </Button>
                                <Button variant="outline" size="lg">
                                    View projects
                                </Button>
                                <Button variant="ghost">Ghost</Button>
                                <Button variant="link">Text link</Button>
                            </div>
                            <div className="flex flex-wrap gap-2">
                                <Badge>Neutral</Badge>
                                <Badge variant="emerald">Emerald</Badge>
                                <Badge variant="gold">Gold</Badge>
                                <Badge variant="outline">Outline</Badge>
                                <Badge variant="success">Covered</Badge>
                                <Badge variant="warning">By arrangement</Badge>
                                <Badge variant="danger">Not covered</Badge>
                            </div>
                            <TrustStrip summary={trustSummary} />
                        </div>
                        <div className="flex flex-col gap-6">
                            <p className="text-sm font-semibold">
                                Logo variants
                            </p>
                            <div className="flex flex-wrap items-end gap-8">
                                <figure className="flex flex-col gap-2">
                                    <Logo variant="stacked" height={96} />
                                    <figcaption className="text-xs text-subtle-foreground">
                                        Stacked
                                    </figcaption>
                                </figure>
                                <figure className="flex flex-col gap-2">
                                    <Logo variant="horizontal" height={48} />
                                    <figcaption className="text-xs text-subtle-foreground">
                                        Horizontal
                                        {brand.horizontal?.isFallback
                                            ? ' (fallback: stacked)'
                                            : ''}
                                    </figcaption>
                                </figure>
                                <figure className="flex flex-col gap-2">
                                    <Logo variant="mark" height={40} />
                                    <figcaption className="text-xs text-subtle-foreground">
                                        Mark
                                        {brand.mark?.isFallback
                                            ? ' (fallback: stacked)'
                                            : ''}
                                    </figcaption>
                                </figure>
                            </div>
                        </div>
                    </div>
                </Section>
            ))}

            {/* 4. Cards */}
            <Section tone="sunken" aria-labelledby="ds-cards">
                <SectionHeader
                    id="ds-cards"
                    eyebrow="Components"
                    title="Cards"
                />
                <div className="mt-10 grid gap-6 md:grid-cols-3">
                    <Card>
                        <CardMedia className="bg-blueprint" />
                        <CardBody>
                            <Heading as="h3" size="h4">
                                Default card
                            </Heading>
                            <p className="text-muted-foreground">
                                Hairline border on a white surface.
                            </p>
                        </CardBody>
                        <CardFooter className="text-sm text-muted-foreground">
                            Footer
                        </CardFooter>
                    </Card>
                    <Card variant="interactive">
                        <CardMedia className="bg-blueprint">
                            <Badge
                                variant="gold"
                                className="absolute top-3 left-3"
                            >
                                {
                                    projectTypeBadges.find(
                                        (item) => item.type === 'example',
                                    )?.badge
                                }
                            </Badge>
                        </CardMedia>
                        <CardBody>
                            <Heading as="h3" size="h4">
                                <CardLink href="#ds-cards">
                                    Interactive card
                                </CardLink>
                            </Heading>
                            <p className="text-muted-foreground">
                                The whole card is one link. Hover or tab to see
                                the gold rule.
                            </p>
                        </CardBody>
                    </Card>
                    <Card variant="inverse">
                        <CardBody>
                            <Eyebrow>Inverse</Eyebrow>
                            <Heading as="h3" size="h3">
                                Free site survey
                            </Heading>
                            <p className="text-muted-foreground">
                                Emerald card for emphasis on light sections.
                            </p>
                            <div className="mt-2">
                                <Button>Book a survey</Button>
                            </div>
                        </CardBody>
                    </Card>
                </div>

                <div className="mt-12 flex flex-col gap-4">
                    <h3 className="text-sm font-semibold">
                        Project-type labels (text from the server)
                    </h3>
                    {projectTypeBadges.map((item) => (
                        <div
                            key={item.type}
                            className="flex flex-wrap items-center gap-3"
                        >
                            <Badge
                                variant={
                                    item.type === 'example' ? 'gold' : 'outline'
                                }
                            >
                                {item.badge}
                            </Badge>
                            <span className="text-sm text-muted-foreground">
                                {item.disclosure}
                            </span>
                        </div>
                    ))}
                </div>
            </Section>

            {/* 5. Forms */}
            <Section tone="paper" aria-labelledby="ds-forms" width="narrow">
                <SectionHeader
                    id="ds-forms"
                    eyebrow="Components"
                    title="Form fields"
                />
                <form
                    className="mt-10 flex flex-col gap-6"
                    onSubmit={(event) => event.preventDefault()}
                >
                    <FormField label="Full name" required>
                        {(control) => (
                            <Input
                                {...control}
                                name="name"
                                autoComplete="name"
                            />
                        )}
                    </FormField>
                    <FormField
                        label="Postcode"
                        hint="So we can check we cover your area."
                        error="Enter a full UK postcode, like LU1 2AB."
                        required
                    >
                        {(control) => (
                            <Input
                                {...control}
                                name="postcode"
                                autoComplete="postal-code"
                                defaultValue="LU1"
                            />
                        )}
                    </FormField>
                    <FormField label="Phone" showOptional>
                        {(control) => (
                            <Input
                                {...control}
                                type="tel"
                                name="phone"
                                autoComplete="tel"
                            />
                        )}
                    </FormField>
                    <FormField label="Budget">
                        {(control) => (
                            <Select name="budget">
                                <SelectTrigger
                                    {...control}
                                    className="h-12 w-full rounded-sm border-charcoal-500 bg-white text-base"
                                >
                                    <SelectValue placeholder="Choose a range" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="a">Option A</SelectItem>
                                    <SelectItem value="b">Option B</SelectItem>
                                </SelectContent>
                            </Select>
                        )}
                    </FormField>
                    <FormField
                        label="Tell us about the project"
                        hint="Rough sizes and any photos help us quote accurately."
                    >
                        {(control) => (
                            <Textarea {...control} name="description" />
                        )}
                    </FormField>
                    <ChoiceTileGroup
                        legend="What do you need?"
                        hint="Choose one."
                    >
                        <ChoiceTile
                            name="need"
                            value="extension"
                            label="Extension"
                            description="Single or double storey"
                            icon={<Home />}
                            defaultChecked
                        />
                        <ChoiceTile
                            name="need"
                            value="loft"
                            label="Loft conversion"
                            description="Dormer, hip-to-gable, mansard"
                            icon={<Ruler />}
                        />
                        <ChoiceTile
                            name="need"
                            value="renovation"
                            label="Renovation"
                            icon={<Hammer />}
                        />
                        <ChoiceTile
                            name="need"
                            value="other"
                            label="Something else"
                            disabled
                        />
                    </ChoiceTileGroup>
                    <div className="flex items-start gap-3">
                        <Checkbox id="ds-consent" className="mt-0.5" />
                        <Label htmlFor="ds-consent" className="font-normal">
                            I agree to be contacted about my enquiry.
                        </Label>
                    </div>
                    <div>
                        <Button size="xl" type="submit">
                            Get my free quote <ArrowRight />
                        </Button>
                    </div>
                </form>
            </Section>

            {/* 6. Trust, rating, image, prose */}
            <Section tone="white" aria-labelledby="ds-trust">
                <SectionHeader
                    id="ds-trust"
                    eyebrow="Components"
                    title="Trust, rating and content"
                />
                <div className="mt-10 flex flex-col gap-10">
                    <div>
                        <h3 className="mb-3 text-sm font-semibold">
                            TrustStrip (full) – built from current records;
                            empty items are omitted
                        </h3>
                        <TrustStrip summary={trustSummary} variant="full" />
                    </div>
                    <div className="flex flex-wrap items-center gap-6">
                        <StarRating value={5} />
                        <StarRating value={4.6} />
                        <StarRating value={3.5} size="sm" />
                    </div>
                    {brand.stacked && (
                        <div>
                            <h3 className="mb-3 text-sm font-semibold">
                                ResponsiveImage (srcset + intrinsic size)
                            </h3>
                            <ResponsiveImage
                                image={{ ...brand.stacked, alt: brand.name }}
                                sizes="(min-width: 768px) 320px, 60vw"
                                className="w-80 border"
                            />
                        </div>
                    )}
                    <Prose>
                        <h2>Prose: rich text from the database</h2>
                        <p>
                            Paragraphs, <a href="#ds-trust">links</a>,{' '}
                            <strong>bold text</strong> and lists are styled to
                            match the site.
                        </p>
                        <ul>
                            <li>Free site survey and written quote</li>
                            <li>Building control and party wall handled</li>
                            <li>One point of contact throughout</li>
                        </ul>
                        <blockquote>Pull quotes use a gold rule.</blockquote>
                    </Prose>
                </div>
            </Section>

            <Section
                tone="charcoal"
                spacing="compact"
                aria-label="Trust strip on charcoal"
            >
                <TrustStrip summary={trustSummary} />
            </Section>
        </div>
    );
}

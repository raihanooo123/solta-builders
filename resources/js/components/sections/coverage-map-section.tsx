import { Link } from '@inertiajs/react';
import { MapPin } from 'lucide-react';
import { useId, useState } from 'react';
import { PostcodeChecker } from '@/components/quote/postcode-checker';
import type { CoverageResponse } from '@/components/quote/postcode-checker';
import { Section } from '@/components/site/section';
import { SectionHeader } from '@/components/site/section-header';
import type {
    CoverageMapData,
    CoverageMapSectionData,
    MapPointData,
} from '@/generated/types';
import { useTranslations } from '@/lib/i18n';

type Pin = { x: number; y: number; postcode: string } | null;

/**
 * The coverage map, drawn by the site from stored positions (no map tiles or
 * third-party requests). A postcode check drops a pin where postcodes.io
 * placed it. The drawing is one labelled image; every place on it is also
 * in the list beside it, with the town links.
 */
export function CoverageMapSection({
    section,
}: {
    section: CoverageMapSectionData;
}) {
    const t = useTranslations();
    const { map } = section;
    const [pin, setPin] = useState<Pin>(null);
    const [pinNote, setPinNote] = useState<string | null>(null);
    const linkedTowns = map.towns.filter((town) => town.href);
    const covered = map.postcodes.filter((p) => p.outcome === 'covered');
    const onRequest = map.postcodes.filter((p) => p.outcome === 'on_request');

    const place = (result: CoverageResponse) => {
        if (result.latitude === null || result.longitude === null) {
            setPin(null);
            setPinNote(t('site.coverage_map.unplaced'));

            return;
        }

        const x =
            (result.longitude - map.projection.west) *
            map.projection.xPerDegree;
        const y =
            (map.projection.north - result.latitude) *
            map.projection.yPerDegree;

        if (x < 0 || y < 0 || x > map.width || y > map.height) {
            setPin(null);
            setPinNote(t('site.coverage_map.outside'));

            return;
        }

        setPin({ x, y, postcode: result.postcode });
        setPinNote(null);
    };

    return (
        <Section tone="paper" aria-labelledby="coverage-map-heading">
            <SectionHeader
                id="coverage-map-heading"
                eyebrow={section.eyebrow}
                title={section.heading}
                intro={section.intro}
            />
            <div className="mt-10 grid gap-8 lg:grid-cols-12">
                <div className="lg:col-span-7">
                    <MapDrawing map={map} pin={pin} />
                    <Legend map={map} />
                </div>
                <div className="flex flex-col gap-6 lg:col-span-5">
                    <div className="rounded-sm border bg-white p-5">
                        <PostcodeChecker
                            action={section.quoteHref}
                            onResult={place}
                        />
                        {pinNote && (
                            <p className="mt-3 text-sm text-muted-foreground">
                                {pinNote}
                            </p>
                        )}
                    </div>

                    {linkedTowns.length > 0 && (
                        <nav aria-labelledby="coverage-map-towns">
                            <h3
                                id="coverage-map-towns"
                                className="font-heading text-h4 font-semibold text-heading"
                            >
                                {t('site.coverage_map.towns')}
                            </h3>
                            <ul className="mt-3 flex flex-wrap gap-x-5 gap-y-1">
                                {linkedTowns.map((town) => (
                                    <li key={town.label}>
                                        <Link
                                            href={town.href!}
                                            className="inline-flex min-h-11 items-center text-link underline underline-offset-4"
                                        >
                                            {town.label}
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        </nav>
                    )}

                    <details className="rounded-sm border bg-white p-5">
                        <summary className="flex min-h-11 cursor-pointer items-center font-semibold text-heading">
                            {t('site.coverage_map.list_heading')}
                        </summary>
                        <div className="mt-3 flex flex-col gap-4 text-sm">
                            {map.base && <p>{map.base.label}</p>}
                            <PlaceList
                                heading={t('site.coverage_map.covered')}
                                places={[
                                    ...map.circles.map((c) => c.label),
                                    ...covered.map((p) => p.label),
                                ]}
                            />
                            <PlaceList
                                heading={t('site.coverage_map.on_request')}
                                places={onRequest.map((p) => p.label)}
                            />
                            <PlaceList
                                heading={t('site.coverage_map.towns')}
                                places={map.towns
                                    .filter((town) => !town.href)
                                    .map((town) => town.label)}
                            />
                        </div>
                    </details>
                </div>
            </div>
        </Section>
    );
}

function PlaceList({ heading, places }: { heading: string; places: string[] }) {
    if (places.length === 0) {
        return null;
    }

    return (
        <div>
            <h4 className="font-semibold text-heading">{heading}</h4>
            <ul className="mt-1 columns-2 gap-4 text-muted-foreground">
                {places.map((label) => (
                    <li key={label}>{label}</li>
                ))}
            </ul>
        </div>
    );
}

function MapDrawing({ map, pin }: { map: CoverageMapData; pin: Pin }) {
    const t = useTranslations();
    const id = useId();
    // Sizes in map units: the map is 1000 units wide at any screen size.
    const dot = 7;

    return (
        <figure className="overflow-hidden rounded-sm border bg-emerald-900">
            <svg
                viewBox={`0 0 ${map.width} ${map.height}`}
                role="img"
                aria-labelledby={`${id}-title ${id}-desc`}
                className="block h-auto w-full"
            >
                <title id={`${id}-title`}>{t('site.coverage_map.title')}</title>
                <desc id={`${id}-desc`}>
                    {t('site.coverage_map.description')}
                </desc>
                <defs>
                    <pattern
                        id={`${id}-grid`}
                        width="50"
                        height="50"
                        patternUnits="userSpaceOnUse"
                    >
                        <path
                            d="M 50 0 L 0 0 0 50"
                            fill="none"
                            stroke="var(--color-gold-500)"
                            strokeOpacity="0.18"
                            strokeWidth="1"
                        />
                    </pattern>
                </defs>
                <rect width="100%" height="100%" fill={`url(#${id}-grid)`} />

                {map.circles.map((circle) => (
                    <circle
                        key={circle.label}
                        cx={circle.cx}
                        cy={circle.cy}
                        r={circle.r}
                        fill="var(--color-gold-500)"
                        fillOpacity={circle.outcome === 'covered' ? 0.12 : 0.05}
                        stroke="var(--color-gold-300)"
                        strokeWidth="2"
                        strokeDasharray="10 8"
                    />
                ))}

                {map.postcodes.map((point) => (
                    <PostcodeDot key={point.label} point={point} r={dot} />
                ))}

                {map.towns.map((town) => (
                    <g key={town.label} className="text-white">
                        <circle
                            cx={town.x}
                            cy={town.y}
                            r={town.href ? 5 : 3.5}
                            fill="currentColor"
                        />
                        {town.href && (
                            <text
                                x={town.x + 10}
                                y={town.y + 6}
                                fill="currentColor"
                                fontSize="20"
                                className="hidden font-semibold sm:inline"
                            >
                                {town.label}
                            </text>
                        )}
                    </g>
                ))}

                {map.base && (
                    <g className="text-gold-300">
                        <circle
                            cx={map.base.x}
                            cy={map.base.y}
                            r="16"
                            fill="none"
                            stroke="currentColor"
                            strokeWidth="3"
                        />
                        <path
                            d={`M ${map.base.x - 24} ${map.base.y} H ${map.base.x + 24} M ${map.base.x} ${map.base.y - 24} V ${map.base.y + 24}`}
                            stroke="currentColor"
                            strokeWidth="2"
                        />
                        <text
                            x={map.base.x + 22}
                            y={map.base.y - 18}
                            fill="currentColor"
                            fontSize="24"
                            className="font-bold"
                        >
                            {map.base.label}
                        </text>
                    </g>
                )}

                {pin && (
                    <g
                        key={`${pin.x}-${pin.y}`}
                        transform={`translate(${pin.x} ${pin.y})`}
                        data-testid="coverage-map-pin"
                    >
                        <g className="motion-safe:animate-pin-drop">
                            <path
                                d="M0 0 C -6 -14 -18 -22 -18 -36 A 18 18 0 1 1 18 -36 C 18 -22 6 -14 0 0 Z"
                                fill="var(--color-danger)"
                                stroke="#fff"
                                strokeWidth="3"
                            />
                            <circle cx="0" cy="-36" r="6" fill="#fff" />
                        </g>
                    </g>
                )}
            </svg>
            {pin && (
                <figcaption className="flex items-center gap-2 bg-white px-4 py-2 text-sm">
                    <MapPin aria-hidden className="size-4 text-danger" />
                    {t('site.coverage_map.your_postcode', {
                        postcode: pin.postcode,
                    })}
                </figcaption>
            )}
        </figure>
    );
}

function PostcodeDot({ point, r }: { point: MapPointData; r: number }) {
    return point.outcome === 'covered' ? (
        <circle cx={point.x} cy={point.y} r={r} fill="var(--color-gold-300)" />
    ) : (
        <circle
            cx={point.x}
            cy={point.y}
            r={r}
            fill="none"
            stroke="var(--color-gold-300)"
            strokeWidth="2.5"
        />
    );
}

function Legend({ map }: { map: CoverageMapData }) {
    const t = useTranslations();
    const hasOnRequest = map.postcodes.some((p) => p.outcome === 'on_request');

    return (
        <ul
            aria-label={t('site.coverage_map.legend')}
            className="mt-3 flex flex-wrap gap-x-6 gap-y-2 text-sm text-muted-foreground"
        >
            <li className="flex items-center gap-2">
                <span aria-hidden className="size-3 rounded-full bg-gold-500" />
                {t('site.coverage_map.covered')}
            </li>
            {hasOnRequest && (
                <li className="flex items-center gap-2">
                    <span
                        aria-hidden
                        className="size-3 rounded-full border-2 border-gold-500"
                    />
                    {t('site.coverage_map.on_request')}
                </li>
            )}
            {map.towns.length > 0 && (
                <li className="flex items-center gap-2">
                    <span
                        aria-hidden
                        className="size-3 rounded-full border-3 border-emerald-900 bg-white"
                    />
                    {t('site.coverage_map.towns')}
                </li>
            )}
        </ul>
    );
}

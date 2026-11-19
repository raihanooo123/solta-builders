import { Link } from '@inertiajs/react';
import { MapPin } from 'lucide-react';
import { Section } from '@/components/site/section';
import { SectionHeader } from '@/components/site/section-header';
import type { NearbyAreasSectionData } from '@/generated/types';

/** Only areas with their own page are sent, so every item is a link. */
export function NearbyAreasSection({
    section,
}: {
    section: NearbyAreasSectionData;
}) {
    return (
        <Section tone="white" aria-labelledby="nearby-heading">
            <SectionHeader
                id="nearby-heading"
                eyebrow={section.eyebrow}
                title={section.heading}
                intro={section.intro}
            />
            <ul className="mt-8 flex flex-wrap gap-2">
                {section.areas.map((area) =>
                    area.href ? (
                        <li key={area.href}>
                            <Link
                                href={area.href}
                                className="inline-flex min-h-11 items-center gap-2 rounded-sm border border-border bg-white px-4 font-semibold text-heading hover:border-emerald-700 hover:bg-accent"
                            >
                                <MapPin
                                    aria-hidden
                                    className="size-4 text-accent-text"
                                />
                                {area.name}
                            </Link>
                        </li>
                    ) : null,
                )}
            </ul>
        </Section>
    );
}

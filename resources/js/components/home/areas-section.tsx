import { Link } from '@inertiajs/react';
import { MapPin } from 'lucide-react';
import { Section } from '@/components/site/section';
import { SectionHeader } from '@/components/site/section-header';
import { Button } from '@/components/ui/button';
import type { AreasSectionData } from '@/generated/types';

/** Areas are linked only where they have their own page (show_page). */
export function AreasSection({ section }: { section: AreasSectionData }) {
    return (
        <Section tone="white" aria-labelledby="areas-heading">
            <SectionHeader
                id="areas-heading"
                eyebrow={section.eyebrow}
                title={section.heading}
                intro={section.intro}
                actions={
                    <Button asChild variant="outline">
                        <Link href={section.checkPostcode.href}>
                            <MapPin aria-hidden />
                            {section.checkPostcode.label}
                        </Link>
                    </Button>
                }
            />
            <div className="mt-12 grid gap-x-8 gap-y-8 sm:grid-cols-2 lg:grid-cols-4">
                {section.groups.map((group) => (
                    <div key={group.name}>
                        <h3 className="mb-2 border-b border-rule/50 pb-2 font-heading text-lg font-bold text-heading">
                            {group.href ? (
                                <Link
                                    href={group.href}
                                    className="underline-offset-4 hover:underline"
                                >
                                    {group.name}
                                </Link>
                            ) : (
                                group.name
                            )}
                        </h3>
                        {group.areas.length > 0 && (
                            <ul className="flex flex-wrap gap-x-3 gap-y-1 text-muted-foreground">
                                {group.areas.map((area) => (
                                    <li key={area.name}>
                                        {area.href ? (
                                            <Link
                                                href={area.href}
                                                className="inline-flex min-h-6 items-center text-link underline underline-offset-4"
                                            >
                                                {area.name}
                                            </Link>
                                        ) : (
                                            area.name
                                        )}
                                    </li>
                                ))}
                            </ul>
                        )}
                    </div>
                ))}
            </div>
        </Section>
    );
}

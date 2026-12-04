import { Link } from '@inertiajs/react';
import { BlueprintDetail } from '@/components/site/blueprint-detail';
import { ResponsiveImage } from '@/components/site/responsive-image';
import { Badge } from '@/components/ui/badge';
import type { ProjectCardData } from '@/generated/types';
import { cn } from '@/lib/utils';

type TileSize = 'large' | 'tall' | 'wide' | 'normal';

/**
 * Mixed tile sizes, in groups of up to five that each fill complete rows of
 * the 4-column grid (so a short portfolio never leaves gaps).
 */
const GROUPS: Record<number, TileSize[]> = {
    1: ['wide'],
    2: ['wide', 'wide'],
    3: ['large', 'tall', 'tall'],
    4: ['large', 'normal', 'normal', 'wide'],
    5: ['large', 'normal', 'normal', 'normal', 'normal'],
};

export function tileSizes(count: number): TileSize[] {
    const sizes: TileSize[] = [];

    for (let start = 0; start < count; start += 5) {
        sizes.push(...GROUPS[Math.min(5, count - start)]);
    }

    return sizes;
}

const SPAN: Record<TileSize, string> = {
    large: 'sm:col-span-2 sm:row-span-2',
    tall: 'sm:row-span-2',
    wide: 'sm:col-span-2',
    normal: '',
};

const SIZES: Record<TileSize, string> = {
    large: '(min-width: 1024px) 50vw, 100vw',
    wide: '(min-width: 1024px) 50vw, 100vw',
    tall: '(min-width: 1024px) 25vw, (min-width: 640px) 50vw, 100vw',
    normal: '(min-width: 1024px) 25vw, (min-width: 640px) 50vw, 100vw',
};

/** Thin gold blueprint corner marks. */
function Corners() {
    return (
        <span aria-hidden className="pointer-events-none absolute inset-2 z-10">
            {(
                [
                    'top-0 left-0',
                    'top-0 right-0 rotate-90',
                    'bottom-0 right-0 rotate-180',
                    'bottom-0 left-0 -rotate-90',
                ] as const
            ).map((position) => (
                <svg
                    key={position}
                    viewBox="0 0 16 16"
                    className={cn('absolute size-4 text-gold-300', position)}
                    fill="none"
                >
                    <path d="M0.5 10V0.5H10" stroke="currentColor" />
                    <circle cx="0.5" cy="0.5" r="1.5" fill="currentColor" />
                </svg>
            ))}
        </span>
    );
}

/**
 * Real work as a bento grid: fixed row heights (no layout shift), lazy
 * images, the type badge always visible, title, location and service
 * revealed on hover or keyboard focus (always shown on touch screens).
 */
export function BentoGrid({
    projects,
    headingLevel = 'h3',
    className,
}: {
    projects: ProjectCardData[];
    headingLevel?: 'h2' | 'h3';
    className?: string;
}) {
    const Title = headingLevel;
    const sizes = tileSizes(projects.length);

    return (
        <ul
            className={cn(
                'grid grid-flow-dense auto-rows-[15rem] gap-3 border border-gold-300/60 p-3 sm:auto-rows-[13rem] sm:grid-cols-2 lg:auto-rows-[15rem] lg:grid-cols-4',
                className,
            )}
        >
            {projects.map((project, index) => {
                const size = sizes[index];

                return (
                    <li
                        key={project.href}
                        className={cn(
                            'relative motion-safe:animate-tile-in',
                            SPAN[size],
                        )}
                        style={{
                            animationDelay: `${Math.min(index, 8) * 40}ms`,
                        }}
                    >
                        <Link
                            href={project.href}
                            className="group relative block size-full overflow-hidden bg-emerald-800 outline-offset-4"
                        >
                            {project.image ? (
                                <ResponsiveImage
                                    image={project.image}
                                    sizes={SIZES[size]}
                                    alt=""
                                    className="size-full object-cover transition-transform duration-500 group-hover:scale-[1.03] group-focus-visible:scale-[1.03] motion-reduce:transition-none"
                                />
                            ) : (
                                <div
                                    aria-hidden
                                    className="tone-emerald size-full bg-blueprint"
                                >
                                    <BlueprintDetail
                                        variant="crosshair"
                                        className="absolute top-1/2 left-1/2 size-20 -translate-1/2"
                                    />
                                </div>
                            )}
                            <Corners />
                            {project.badge && (
                                <Badge
                                    variant="gold"
                                    className="absolute top-3 left-3 z-20 shadow"
                                >
                                    {project.badge}
                                </Badge>
                            )}
                            <span
                                className={cn(
                                    'absolute inset-x-0 bottom-0 z-20 flex flex-col gap-1 bg-linear-to-t from-charcoal-950/90 via-charcoal-950/70 to-transparent p-4 pt-12 text-white transition-opacity duration-300',
                                    // Hover/focus reveal where a pointer can hover; always visible on touch.
                                    'motion-reduce:transition-none [@media(hover:hover)]:opacity-0 [@media(hover:hover)]:group-hover:opacity-100 [@media(hover:hover)]:group-focus-visible:opacity-100',
                                )}
                            >
                                {(project.serviceName ||
                                    project.locationLabel) && (
                                    <span className="text-xs font-semibold tracking-[0.08em] text-gold-200 uppercase">
                                        {[
                                            project.serviceName,
                                            project.locationLabel,
                                        ]
                                            .filter(Boolean)
                                            .join(' · ')}
                                    </span>
                                )}
                                <Title className="font-heading text-lg leading-tight font-semibold">
                                    {project.title}
                                </Title>
                            </span>
                        </Link>
                    </li>
                );
            })}
        </ul>
    );
}

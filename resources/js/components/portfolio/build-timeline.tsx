import { Heading } from "@/components/site/heading";
import { ResponsiveImage } from "@/components/site/responsive-image";
import { Section } from "@/components/site/section";
import { SectionHeader } from "@/components/site/section-header";
import type { TimelineData } from "@/generated/types";

/**
 * The build in stages: an ordered list down a gold rule, each stage with its
 * label, what happened and an optional photo (fixed 4:3, lazy-loaded).
 */
export function BuildTimeline({ timeline }: { timeline: TimelineData }) {
    return (
        <Section tone="white" aria-labelledby="timeline-heading">
            <SectionHeader
                id="timeline-heading"
                eyebrow={timeline.eyebrow}
                title={timeline.heading}
                intro={timeline.intro}
            />
            <ol className="mt-10 flex max-w-4xl flex-col border-l-2 border-rule">
                {timeline.steps.map((step, index) => (
                    <li
                        key={`${index}-${step.title}`}
                        className="relative pb-10 pl-8 last:pb-0"
                    >
                        <span
                            aria-hidden
                            className="absolute top-1 -left-[9px] size-4 rotate-45 border-2 border-rule bg-white"
                        />
                        <div className="grid gap-5 md:grid-cols-[1fr_minmax(0,18rem)] md:items-start">
                            <div className="flex flex-col gap-2">
                                {step.stageLabel && (
                                    <p className="text-xs font-semibold tracking-[0.08em] text-accent-text uppercase">
                                        {step.stageLabel}
                                    </p>
                                )}
                                <Heading as="h3" size="h4">
                                    {step.title}
                                </Heading>
                                {step.body && (
                                    <p className="text-muted-foreground">
                                        {step.body}
                                    </p>
                                )}
                            </div>
                            {step.photo && (
                                <div className="aspect-[4/3] overflow-hidden rounded-sm bg-muted">
                                    <ResponsiveImage
                                        image={step.photo}
                                        sizes="(min-width: 768px) 288px, calc(100vw - 64px)"
                                        className="size-full object-cover"
                                    />
                                </div>
                            )}
                        </div>
                    </li>
                ))}
            </ol>
        </Section>
    );
}

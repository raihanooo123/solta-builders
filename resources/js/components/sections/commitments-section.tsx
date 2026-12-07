import { CircleCheck } from "lucide-react";
import { Heading } from "@/components/site/heading";
import { Section } from "@/components/site/section";
import { SectionHeader } from "@/components/site/section-header";
import type { CommitmentsSectionData } from "@/generated/types";

export function CommitmentsSection({
    section,
}: {
    section: CommitmentsSectionData;
}) {
    return (
        <Section tone="emerald" blueprint aria-labelledby="commitments-heading">
            <SectionHeader
                id="commitments-heading"
                eyebrow={section.eyebrow}
                title={section.heading}
                intro={section.intro}
            />
            <ul className="mt-12 grid gap-x-6 gap-y-10 sm:grid-cols-2 lg:grid-cols-3">
                {section.items.map((item) => (
                    <li
                        key={item.title}
                        className="flex flex-col gap-3 border-t-2 border-rule pt-5"
                    >
                        <CircleCheck
                            aria-hidden
                            className="size-7 text-accent-text"
                        />
                        <Heading as="h3" size="h4">
                            {item.title}
                        </Heading>
                        {item.body && (
                            <p className="text-muted-foreground">{item.body}</p>
                        )}
                    </li>
                ))}
            </ul>
        </Section>
    );
}

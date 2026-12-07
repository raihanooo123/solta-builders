import { ProtectionDetails } from "@/components/protection/protection-details";
import { ProtectionPanel } from "@/components/protection/protection-panel";
import { Section } from "@/components/site/section";
import { SectionHeader } from "@/components/site/section-header";
import type { ProtectionSectionData } from "@/generated/types";

/** Full on /your-protection; a compact panel linking there elsewhere. */
export function ProtectionSection({
    section,
}: {
    section: ProtectionSectionData;
}) {
    return (
        <Section
            tone={section.compact ? "paper" : "white"}
            aria-labelledby="protection-heading"
        >
            <SectionHeader
                id="protection-heading"
                eyebrow={section.eyebrow}
                title={section.heading}
                intro={section.intro}
            />
            {section.compact ? (
                <ProtectionPanel
                    protection={section.protection}
                    className="mt-10"
                />
            ) : (
                <ProtectionDetails protection={section.protection} />
            )}
        </Section>
    );
}

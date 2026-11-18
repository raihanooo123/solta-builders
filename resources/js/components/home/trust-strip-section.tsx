import { Section } from '@/components/site/section';
import { TrustStrip } from '@/components/site/trust-strip';
import type { TrustStripSectionData } from '@/generated/types';

export function TrustStripSection({
    section,
}: {
    section: TrustStripSectionData;
}) {
    return (
        <Section tone="white" spacing="none" className="border-b py-5">
            <TrustStrip summary={section.trust} variant="compact" />
        </Section>
    );
}

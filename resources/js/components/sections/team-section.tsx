import { Section } from '@/components/site/section';
import { SectionHeader } from '@/components/site/section-header';
import { TeamMemberCard } from '@/components/team/team-member-card';
import type { TeamSectionData } from '@/generated/types';

export function TeamSection({ section }: { section: TeamSectionData }) {
    return (
        <Section tone="white" aria-labelledby="team-heading">
            <SectionHeader
                id="team-heading"
                eyebrow={section.eyebrow}
                title={section.heading}
                intro={section.intro}
            />
            <ul className="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                {section.members.map((member) => (
                    <li key={member.name}>
                        <TeamMemberCard member={member} />
                    </li>
                ))}
            </ul>
        </Section>
    );
}

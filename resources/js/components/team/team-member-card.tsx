import { Card, CardBody } from '@/components/site/card';
import { Heading } from '@/components/site/heading';
import { ResponsiveImage } from '@/components/site/responsive-image';
import type { TeamMemberCardData } from '@/generated/types';
import { useTranslations } from '@/lib/i18n';

/**
 * A real team member. Without a photo their initials are shown on a plain
 * square (never a stock photo); the square keeps the layout stable.
 */
export function TeamMemberCard({ member }: { member: TeamMemberCardData }) {
    const t = useTranslations();

    return (
        <Card className="h-full">
            <div className="relative aspect-square overflow-hidden bg-emerald-900">
                {member.photo ? (
                    <ResponsiveImage
                        image={member.photo}
                        sizes="(min-width: 1024px) 280px, (min-width: 640px) 45vw, 90vw"
                        className="size-full object-cover"
                    />
                ) : (
                    <span
                        aria-hidden
                        className="flex size-full items-center justify-center font-heading text-[4rem] font-bold tracking-wide text-gold-300"
                    >
                        {member.initials}
                    </span>
                )}
            </div>
            <CardBody>
                <div>
                    <Heading as="h3" size="h4">
                        {member.name}
                    </Heading>
                    <p className="font-semibold text-accent-text">
                        {member.role}
                    </p>
                </div>
                {member.experience && (
                    <p className="text-sm text-muted-foreground">
                        {member.experience}
                    </p>
                )}
                {member.bio && <p>{member.bio}</p>}
                {member.qualifications.length > 0 && (
                    <div>
                        <p className="sr-only">
                            {t('site.team.qualifications')}
                        </p>
                        <ul
                            className="flex flex-wrap gap-2"
                            aria-label={t('site.team.qualifications')}
                        >
                            {member.qualifications.map((qualification) => (
                                <li
                                    key={qualification}
                                    className="rounded-sm border px-2 py-1 text-xs font-semibold text-heading"
                                >
                                    {qualification}
                                </li>
                            ))}
                        </ul>
                    </div>
                )}
            </CardBody>
        </Card>
    );
}

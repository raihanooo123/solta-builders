import { Link } from '@inertiajs/react';
import { BookOpen } from 'lucide-react';
import { BlueprintDetail } from '@/components/site/blueprint-detail';
import { Card, CardBody, CardLink, CardMedia } from '@/components/site/card';
import { Heading } from '@/components/site/heading';
import { ResponsiveImage } from '@/components/site/responsive-image';
import { Badge } from '@/components/ui/badge';
import type { GuideCardData } from '@/generated/types';

/** A guide card: type, title, summary and reading time. The image is decorative. */
export function GuideCard({
    guide,
    headingLevel = 'h3',
}: {
    guide: GuideCardData;
    headingLevel?: 'h2' | 'h3';
}) {
    return (
        <Card variant="interactive" className="w-full bg-white">
            <CardMedia ratio="16/9" className="relative bg-emerald-800">
                {guide.image ? (
                    <ResponsiveImage
                        image={guide.image}
                        sizes="(min-width: 1024px) 33vw, (min-width: 640px) 50vw, 100vw"
                        className="size-full object-cover"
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
                <Badge
                    variant="gold"
                    className="absolute top-3 left-3 z-10 shadow"
                >
                    {guide.typeLabel}
                </Badge>
            </CardMedia>
            <CardBody className="gap-2">
                <Heading as={headingLevel} size="h4">
                    <CardLink asChild>
                        <Link href={guide.href}>{guide.title}</Link>
                    </CardLink>
                </Heading>
                {guide.summary && (
                    <p className="text-muted-foreground">{guide.summary}</p>
                )}
                <p className="mt-auto flex items-center gap-2 pt-2 text-sm text-muted-foreground">
                    <BookOpen aria-hidden className="size-4 shrink-0" />
                    {guide.readingTime}
                </p>
            </CardBody>
        </Card>
    );
}

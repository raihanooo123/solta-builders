import { Link } from '@inertiajs/react';
import { GuideCard } from '@/components/guides/guide-card';
import { PageSections } from '@/components/sections/page-sections';
import { PageMeta } from '@/components/site/page-meta';
import { Section } from '@/components/site/section';
import type {
    FilterOptionData,
    GuideCardData,
    SeoData,
} from '@/generated/types';
import { useTranslations } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import type { HomeSection } from '@/types/home';

/**
 * /guides: hero, the guides (filtered by type through ?type=, offered only
 * when there is more than one type), then the remaining sections.
 */
export default function GuidesIndex({
    sections,
    guides,
    types,
    type,
    seo,
}: {
    sections: HomeSection[];
    guides: GuideCardData[];
    types: FilterOptionData[];
    type: string | null;
    seo: SeoData;
}) {
    const t = useTranslations();
    const [hero, ...rest] = sections;
    const options = [
        { value: null, label: t('site.guides.filter_all') },
        ...types,
    ];

    return (
        <>
            <PageMeta seo={seo} />
            {hero && <PageSections sections={[hero]} />}

            <Section tone="paper" aria-labelledby="guides-list-heading">
                <h2 id="guides-list-heading" className="sr-only">
                    {t('site.guides.heading')}
                </h2>
                {types.length > 0 && (
                    <nav aria-label={t('site.guides.filter_label')}>
                        <ul className="flex flex-wrap gap-2">
                            {options.map((option) => {
                                const current = option.value === type;

                                return (
                                    <li key={option.value ?? 'all'}>
                                        <Link
                                            href={
                                                option.value
                                                    ? `/guides?type=${option.value}`
                                                    : '/guides'
                                            }
                                            preserveScroll
                                            aria-current={
                                                current ? 'page' : undefined
                                            }
                                            className={cn(
                                                'inline-flex min-h-11 items-center rounded-sm border-2 px-4 text-sm font-semibold transition-colors',
                                                current
                                                    ? 'border-emerald-800 bg-emerald-800 text-white'
                                                    : 'border-border bg-white text-heading hover:border-emerald-800',
                                            )}
                                        >
                                            {option.label}
                                        </Link>
                                    </li>
                                );
                            })}
                        </ul>
                    </nav>
                )}
                {guides.length > 0 ? (
                    <ul className="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                        {guides.map((guide) => (
                            <li key={guide.href} className="flex">
                                <GuideCard guide={guide} />
                            </li>
                        ))}
                    </ul>
                ) : (
                    <p role="status" className="mt-8 text-muted-foreground">
                        {t('site.guides.empty')}
                    </p>
                )}
            </Section>

            <PageSections sections={rest} />
        </>
    );
}

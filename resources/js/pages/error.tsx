import { Link, usePage } from '@inertiajs/react';
import { Phone } from 'lucide-react';
import { Eyebrow } from '@/components/site/eyebrow';
import { Heading } from '@/components/site/heading';
import { PageMeta } from '@/components/site/page-meta';
import { Section } from '@/components/site/section';
import { Button } from '@/components/ui/button';
import type { SeoData } from '@/generated/types';
import { useTranslations } from '@/lib/i18n';
import { home } from '@/routes';
import { index as servicesIndex } from '@/routes/services';

/** 403, 404, 410 and 429 inside the site layout (500/503: errors/server.blade.php). */
export default function ErrorPage({
    status,
    seo,
}: {
    status: 403 | 404 | 410 | 429;
    seo: SeoData;
}) {
    const { company } = usePage().props;
    const t = useTranslations();

    return (
        <>
            <PageMeta seo={seo} />
            <Section tone="paper" blueprint aria-labelledby="error-title">
                <div className="flex max-w-3xl flex-col gap-5">
                    <Eyebrow>{t('site.errors.code', { status })}</Eyebrow>
                    <Heading as="h1" id="error-title">
                        {t(`site.errors.${status}.title`)}
                    </Heading>
                    <p className="text-lead text-muted-foreground">
                        {t(`site.errors.${status}.body`)}
                    </p>
                    <div className="flex flex-wrap gap-3">
                        <Button asChild size="lg">
                            <Link href={home()}>{t('site.errors.home')}</Link>
                        </Button>
                        <Button asChild variant="outline" size="lg">
                            <Link href={servicesIndex()}>
                                {t('site.errors.services')}
                            </Link>
                        </Button>
                        {company.phone && (
                            <Button asChild variant="outline" size="lg">
                                <a href={company.phone.href}>
                                    <Phone aria-hidden />
                                    <span className="tabular-nums">
                                        {t('site.errors.call', {
                                            phone: company.phone.label,
                                        })}
                                    </span>
                                </a>
                            </Button>
                        )}
                    </div>
                </div>
            </Section>
        </>
    );
}

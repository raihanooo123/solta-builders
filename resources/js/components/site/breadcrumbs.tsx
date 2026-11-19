import { Link } from '@inertiajs/react';
import { Fragment } from 'react';
import {
    Breadcrumb,
    BreadcrumbItem,
    BreadcrumbLink,
    BreadcrumbList,
    BreadcrumbPage,
    BreadcrumbSeparator,
} from '@/components/ui/breadcrumb';
import type { BreadcrumbData } from '@/generated/types';
import { useTranslations } from '@/lib/i18n';
import { cn } from '@/lib/utils';

/** The last crumb is the current page (no link, aria-current="page"). */
export function Breadcrumbs({
    items,
    className,
}: {
    items: BreadcrumbData[];
    className?: string;
}) {
    const t = useTranslations();

    if (items.length === 0) {
        return null;
    }

    return (
        <Breadcrumb
            aria-label={t('site.breadcrumbs.label')}
            className={className}
        >
            <BreadcrumbList className="text-muted-foreground">
                {items.map((item, index) => (
                    <Fragment key={`${item.label}-${index}`}>
                        {index > 0 && <BreadcrumbSeparator />}
                        <BreadcrumbItem>
                            {item.href ? (
                                <BreadcrumbLink asChild>
                                    <Link
                                        href={item.href}
                                        className={cn(
                                            // 24px tall: WCAG 2.2 minimum target size.
                                            'inline-flex min-h-6 items-center rounded-sm underline-offset-4 hover:text-foreground hover:underline',
                                        )}
                                    >
                                        {item.label}
                                    </Link>
                                </BreadcrumbLink>
                            ) : (
                                <BreadcrumbPage className="font-semibold text-foreground">
                                    {item.label}
                                </BreadcrumbPage>
                            )}
                        </BreadcrumbItem>
                    </Fragment>
                ))}
            </BreadcrumbList>
        </Breadcrumb>
    );
}

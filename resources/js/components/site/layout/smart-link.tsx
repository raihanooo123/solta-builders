import { Link } from '@inertiajs/react';
import type { ComponentProps } from 'react';
import { useTranslations } from '@/lib/i18n';

type SmartLinkProps = Omit<ComponentProps<'a'>, 'href'> & {
    href: string;
    isExternal?: boolean;
};

const nonPageLink = /^(mailto:|tel:|https?:\/\/)/i;

/**
 * Inertia <Link> for pages on this site; a plain <a> for mail, phone and other
 * sites. External links open in a new tab and say so to screen readers.
 */
export function SmartLink({
    href,
    isExternal = false,
    children,
    ...props
}: SmartLinkProps) {
    const t = useTranslations();

    if (isExternal) {
        return (
            <a href={href} target="_blank" rel="noopener noreferrer" {...props}>
                {children}
                <span className="sr-only"> {t('site.opens_in_new_tab')}</span>
            </a>
        );
    }

    if (nonPageLink.test(href)) {
        return (
            <a href={href} {...props}>
                {children}
            </a>
        );
    }

    // Inertia's Link types its event handlers against Element, not HTMLAnchorElement.
    const linkProps = props as Omit<ComponentProps<typeof Link>, 'href'>;

    return (
        <Link href={href} {...linkProps}>
            {children}
        </Link>
    );
}

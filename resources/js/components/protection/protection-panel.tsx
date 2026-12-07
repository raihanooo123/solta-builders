import { Link } from '@inertiajs/react';
import {
    ArrowRight,
    BadgeCheck,
    HandshakeIcon,
    ShieldCheck,
} from 'lucide-react';
import type { ProtectionSummaryData } from '@/generated/types';
import { useTranslations } from '@/lib/i18n';
import { cn } from '@/lib/utils';

/**
 * Compact list of guarantees, insurance and memberships (names only), with a
 * link to /your-protection for the detail. Used on service pages and beside
 * the quote form. Only real, current records reach it.
 */
export function ProtectionPanel({
    protection,
    className,
}: {
    protection: ProtectionSummaryData;
    className?: string;
}) {
    const t = useTranslations();
    const items = [
        ...protection.guarantees.map((guarantee) => ({
            key: `g-${guarantee.name}`,
            icon: HandshakeIcon,
            label: guarantee.name,
            detail: guarantee.provider ?? guarantee.duration,
        })),
        ...protection.insurance.map((policy) => ({
            key: `i-${policy.label}`,
            icon: ShieldCheck,
            label: t('site.trust.insurance', { type: policy.label }),
            detail: policy.cover,
        })),
        ...protection.accreditations.map((accreditation) => ({
            key: `a-${accreditation.name}`,
            icon: BadgeCheck,
            label: accreditation.name,
            detail: accreditation.membershipNumber
                ? `${t('site.protection.membership')} ${accreditation.membershipNumber}`
                : null,
        })),
    ];

    return (
        <div className={cn('rounded-sm border bg-white p-5 sm:p-6', className)}>
            <ul className="grid gap-x-8 gap-y-4 sm:grid-cols-2">
                {items.map(({ key, icon: Icon, label, detail }) => (
                    <li key={key} className="flex gap-3">
                        <Icon
                            aria-hidden
                            className="mt-0.5 size-5 shrink-0 text-accent-text"
                        />
                        <span>
                            <span className="font-semibold text-heading">
                                {label}
                            </span>
                            {detail && (
                                <span className="block text-sm text-muted-foreground">
                                    {detail}
                                </span>
                            )}
                        </span>
                    </li>
                ))}
            </ul>
            {protection.href && (
                <Link
                    href={protection.href}
                    className="mt-5 inline-flex min-h-6 items-center gap-2 font-semibold text-link underline-offset-4 hover:underline"
                >
                    {t('site.protection.more')}
                    <ArrowRight aria-hidden className="size-4" />
                </Link>
            )}
        </div>
    );
}

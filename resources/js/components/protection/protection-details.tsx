import {
    BadgeCheck,
    ExternalLink,
    FileText,
    HandshakeIcon,
    ShieldCheck,
} from 'lucide-react';
import type { ReactNode } from 'react';
import { Card, CardBody } from '@/components/site/card';
import { Heading } from '@/components/site/heading';
import { Prose } from '@/components/site/prose';
import { Badge } from '@/components/ui/badge';
import type { ProtectionSummaryData } from '@/generated/types';
import { useTranslations } from '@/lib/i18n';

/**
 * /your-protection in full: each guarantee with its terms and provider, each
 * policy with what it covers (policy number and certificate only when the
 * owner has made the certificate public), and each membership with a link to
 * check it. Groups with nothing in them are left out.
 */
export function ProtectionDetails({
    protection,
}: {
    protection: ProtectionSummaryData;
}) {
    const t = useTranslations();

    return (
        <div className="mt-12 flex flex-col gap-14">
            {protection.guarantees.length > 0 && (
                <Group
                    id="protection-guarantees"
                    title={t('site.protection.guarantees')}
                >
                    {protection.guarantees.map((guarantee) => (
                        <li key={guarantee.name} className="flex">
                            <Card className="w-full">
                                <CardBody>
                                    <div className="flex items-start gap-3">
                                        <HandshakeIcon
                                            aria-hidden
                                            className="mt-1 size-6 shrink-0 text-accent-text"
                                        />
                                        <div className="flex flex-col gap-2">
                                            <Badge
                                                variant="neutral"
                                                className="self-start"
                                            >
                                                {guarantee.typeLabel}
                                            </Badge>
                                            <Heading as="h4" size="h4">
                                                {guarantee.name}
                                            </Heading>
                                        </div>
                                    </div>
                                    <p>{guarantee.summary}</p>
                                    <Facts
                                        facts={[
                                            [
                                                t('site.protection.duration'),
                                                guarantee.duration,
                                            ],
                                            [
                                                t('site.protection.provider'),
                                                guarantee.provider &&
                                                    (guarantee.providerUrl ? (
                                                        <ExternalAnchor
                                                            href={
                                                                guarantee.providerUrl
                                                            }
                                                        >
                                                            {guarantee.provider}
                                                        </ExternalAnchor>
                                                    ) : (
                                                        guarantee.provider
                                                    )),
                                            ],
                                            [
                                                t('site.protection.reference'),
                                                guarantee.reference,
                                            ],
                                        ]}
                                    />
                                    {guarantee.termsHtml && (
                                        <details className="group rounded-sm border bg-paper p-4">
                                            <summary className="cursor-pointer font-semibold text-heading">
                                                {t('site.protection.terms')}
                                            </summary>
                                            <Prose
                                                html={guarantee.termsHtml}
                                                className="mt-3 text-sm"
                                            />
                                        </details>
                                    )}
                                    {guarantee.termsDocumentUrl && (
                                        <ExternalAnchor
                                            href={guarantee.termsDocumentUrl}
                                            icon={FileText}
                                        >
                                            {t(
                                                'site.protection.terms_document',
                                            )}
                                        </ExternalAnchor>
                                    )}
                                </CardBody>
                            </Card>
                        </li>
                    ))}
                </Group>
            )}

            {protection.insurance.length > 0 && (
                <Group
                    id="protection-insurance"
                    title={t('site.protection.insurance')}
                >
                    {protection.insurance.map((policy) => (
                        <li key={policy.label} className="flex">
                            <Card className="w-full">
                                <CardBody>
                                    <div className="flex items-start gap-3">
                                        <ShieldCheck
                                            aria-hidden
                                            className="mt-1 size-6 shrink-0 text-accent-text"
                                        />
                                        <Heading as="h4" size="h4">
                                            {t('site.trust.insurance', {
                                                type: policy.label,
                                            })}
                                        </Heading>
                                    </div>
                                    <p>{policy.summary}</p>
                                    <Facts
                                        facts={[
                                            [
                                                t('site.protection.cover'),
                                                policy.cover,
                                            ],
                                            [
                                                t('site.protection.insurer'),
                                                policy.insurer,
                                            ],
                                            [
                                                t(
                                                    'site.protection.valid_until',
                                                ),
                                                policy.validUntil,
                                            ],
                                            [
                                                t(
                                                    'site.protection.policy_number',
                                                ),
                                                policy.policyNumber,
                                            ],
                                        ]}
                                    />
                                    {policy.certificateUrl && (
                                        <ExternalAnchor
                                            href={policy.certificateUrl}
                                            icon={FileText}
                                        >
                                            {t('site.protection.certificate')}
                                        </ExternalAnchor>
                                    )}
                                </CardBody>
                            </Card>
                        </li>
                    ))}
                </Group>
            )}

            {protection.accreditations.length > 0 && (
                <Group
                    id="protection-memberships"
                    title={t('site.protection.accreditations')}
                >
                    {protection.accreditations.map((accreditation) => (
                        <li key={accreditation.name} className="flex">
                            <Card className="w-full">
                                <CardBody>
                                    <div className="flex items-center gap-3">
                                        {accreditation.logoUrl ? (
                                            <img
                                                src={accreditation.logoUrl}
                                                alt=""
                                                className="h-10 w-auto"
                                                loading="lazy"
                                                decoding="async"
                                            />
                                        ) : (
                                            <BadgeCheck
                                                aria-hidden
                                                className="size-6 shrink-0 text-accent-text"
                                            />
                                        )}
                                        <Heading as="h4" size="h4">
                                            {accreditation.name}
                                        </Heading>
                                    </div>
                                    <Facts
                                        facts={[
                                            [
                                                t('site.protection.membership'),
                                                accreditation.membershipNumber,
                                            ],
                                        ]}
                                    />
                                    {accreditation.verificationUrl && (
                                        <ExternalAnchor
                                            href={accreditation.verificationUrl}
                                        >
                                            {t('site.protection.verify')}
                                        </ExternalAnchor>
                                    )}
                                </CardBody>
                            </Card>
                        </li>
                    ))}
                </Group>
            )}
        </div>
    );
}

function Group({
    id,
    title,
    children,
}: {
    id: string;
    title: string;
    children: ReactNode;
}) {
    return (
        <section aria-labelledby={id}>
            <Heading as="h3" size="h3" id={id}>
                {title}
            </Heading>
            <ul className="mt-6 grid gap-6 md:grid-cols-2">{children}</ul>
        </section>
    );
}

function Facts({ facts }: { facts: [string, ReactNode][] }) {
    const shown = facts.filter(
        ([, value]) => value !== null && value !== undefined && value !== '',
    );

    if (shown.length === 0) {
        return null;
    }

    return (
        <dl className="grid grid-cols-[auto_1fr] gap-x-4 gap-y-1 text-sm">
            {shown.map(([label, value]) => (
                <div key={label} className="contents">
                    <dt className="text-muted-foreground">{label}</dt>
                    <dd className="font-medium text-heading tabular-nums">
                        {value}
                    </dd>
                </div>
            ))}
        </dl>
    );
}

function ExternalAnchor({
    href,
    icon: Icon = ExternalLink,
    children,
}: {
    href: string;
    icon?: typeof ExternalLink;
    children: ReactNode;
}) {
    const t = useTranslations();

    return (
        <a
            href={href}
            target="_blank"
            rel="noopener noreferrer"
            className="inline-flex min-h-6 items-center gap-2 self-start font-semibold text-link underline-offset-4 hover:underline"
        >
            <Icon aria-hidden className="size-4" />
            {children}
            <span className="sr-only">
                {' '}
                {t('site.protection.certificate_note')}
            </span>
        </a>
    );
}

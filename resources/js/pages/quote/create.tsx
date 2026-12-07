import { useForm, usePage } from '@inertiajs/react';
import { FileText, ImageIcon, X } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import type { ChangeEvent, FormEvent } from 'react';
import { NextSteps } from '@/components/enquiries/next-steps';
import { ProtectionPanel } from '@/components/protection/protection-panel';
import { PostcodeChecker } from '@/components/quote/postcode-checker';
import { Turnstile } from '@/components/quote/turnstile';
import { ChoiceTile, ChoiceTileGroup } from '@/components/site/choice-tile';
import { Container } from '@/components/site/container';
import { Eyebrow } from '@/components/site/eyebrow';
import { FieldError, FormField } from '@/components/site/form-field';
import { Heading } from '@/components/site/heading';
import { PageMeta } from '@/components/site/page-meta';
import { Section } from '@/components/site/section';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input, fieldClasses } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import type {
    ProcessSectionData,
    ProtectionSummaryData,
    SeoData,
} from '@/generated/types';
import { GOALS, useTrackGoal } from '@/lib/analytics';
import { useEnquiryContext } from '@/lib/enquiry-context';
import { useTranslations } from '@/lib/i18n';
import { cn } from '@/lib/utils';

type Option = { value: string; label: string };

type Props = {
    seo: SeoData;
    initial: {
        postcode: string;
        service_id: number | null;
        utm: Record<string, string>;
        landing_page: string | null;
        referrer: string | null;
        similar_project: string | null;
    };
    /** From "Planning a similar project?" on a project page. */
    similarProject: { slug: string; title: string } | null;
    formToken: string;
    services: Option[];
    options: {
        customerTypes: Option[];
        timeframes: Option[];
        budgetBands: Option[];
        contactMethods: Option[];
    };
    uploads: {
        maxFiles: number;
        maxFileMb: number;
        maxTotalMb: number;
        accept: string;
    };
    turnstile: { enabled: boolean; siteKey: string };
    privacyHref: string | null;
    /** Guarantees, insurance and memberships; null while there are none. */
    protection: ProtectionSummaryData | null;
    /** From the estimator: the range shown, carried in an encrypted token. */
    estimate: {
        token: string;
        display: string;
        vatNote: string;
        /** "28 m², standard finish, roof lights" */
        summary: string | null;
    } | null;
    /** "What happens next?"; null while it is switched off. */
    nextSteps: ProcessSectionData | null;
};

type QuoteForm = {
    postcode: string;
    service_id: string;
    similar_project: string;
    description: string;
    timeframe: string;
    budget_band: string;
    attachments: File[];
    name: string;
    email: string;
    phone: string;
    preferred_contact_method: string;
    customer_type: string;
    contact_consent: boolean;
    marketing_consent: boolean;
    turnstile_token: string;
    website: string;
    form_token: string;
    landing_page: string;
    referrer: string;
    utm_source: string;
    utm_medium: string;
    utm_campaign: string;
    utm_term: string;
    utm_content: string;
    estimate_token: string;
};

const STEPS = ['postcode', 'project', 'contact', 'review'] as const;
type Step = (typeof STEPS)[number];

/** Fields validated before leaving each step (Precognition, against the real server rules). */
const STEP_FIELDS: Record<Step, (keyof QuoteForm)[]> = {
    postcode: ['postcode'],
    project: ['service_id', 'description', 'timeframe', 'budget_band'],
    contact: [
        'name',
        'email',
        'phone',
        'preferred_contact_method',
        'customer_type',
    ],
    review: [
        'contact_consent',
        'marketing_consent',
        'turnstile_token',
        'website',
        'form_token',
        'estimate_token',
    ],
};

function stepForField(field: string): Step {
    const key = field.split('.')[0] as keyof QuoteForm;

    if (key === 'attachments') {
        return 'project';
    }

    return STEPS.find((step) => STEP_FIELDS[step].includes(key)) ?? 'review';
}

const megabytes = (bytes: number) => bytes / (1024 * 1024);

/**
 * The quote form: four steps, each validated on the server (Precognition)
 * before moving on. Focus moves to the step heading, or to the error summary
 * when something needs fixing.
 */
export default function QuoteCreate({
    seo,
    initial,
    formToken,
    services,
    options,
    uploads,
    turnstile,
    privacyHref,
    estimate,
    protection,
    similarProject,
    nextSteps,
}: Props) {
    const t = useTranslations();
    const trackGoal = useTrackGoal();
    const { company } = usePage().props;
    const [step, setStep] = useState<Step>('postcode');
    const [fileError, setFileError] = useState<string | null>(null);
    const [turnstileReset, setTurnstileReset] = useState(0);
    const headingRef = useRef<HTMLHeadingElement>(null);
    const summaryRef = useRef<HTMLDivElement>(null);
    const firstRender = useRef(true);

    const form = useForm<QuoteForm>('post', '/quote', {
        postcode: initial.postcode,
        service_id: initial.service_id ? String(initial.service_id) : '',
        similar_project: initial.similar_project ?? '',
        // A starting point from the estimator; the visitor edits it.
        description: estimate?.summary
            ? t('site.quote.estimate_description', {
                  summary: estimate.summary,
              })
            : '',
        timeframe: '',
        budget_band: '',
        attachments: [],
        name: '',
        email: '',
        phone: '',
        preferred_contact_method: '',
        customer_type: '',
        contact_consent: false,
        marketing_consent: false,
        turnstile_token: '',
        website: '',
        form_token: formToken,
        landing_page: initial.landing_page ?? '',
        referrer: initial.referrer ?? '',
        utm_source: initial.utm.utm_source ?? '',
        utm_medium: initial.utm.utm_medium ?? '',
        utm_campaign: initial.utm.utm_campaign ?? '',
        utm_term: initial.utm.utm_term ?? '',
        utm_content: initial.utm.utm_content ?? '',
        estimate_token: estimate?.token ?? '',
    });

    const index = STEPS.indexOf(step);

    // The WhatsApp buttons mention the chosen service, and the postcode once
    // the first step has accepted it.
    useEnquiryContext({
        service:
            services.find((option) => option.value === form.data.service_id)
                ?.label ?? null,
        postcode: index > 0 ? form.data.postcode.trim().toUpperCase() : null,
    });
    const errors = form.errors as Record<string, string | undefined>;
    const stepErrors = Object.entries(errors).filter(
        ([field, message]) => message && stepForField(field) === step,
    );
    const attachmentErrors = Object.entries(errors)
        .filter(
            ([field, message]) => message && field.startsWith('attachments'),
        )
        .map(([, message]) => message as string);

    // Move focus to the new step's heading (not on first load).
    useEffect(() => {
        if (firstRender.current) {
            firstRender.current = false;

            return;
        }

        headingRef.current?.focus();
    }, [step]);

    // Focus the error summary once it has rendered with the new errors. (A
    // requestAnimationFrame could run before React commits the summary.)
    const focusSummaryPending = useRef(false);
    const showErrors = () => {
        if (summaryRef.current) {
            summaryRef.current.focus();
        } else {
            focusSummaryPending.current = true;
        }
    };

    useEffect(() => {
        if (focusSummaryPending.current && summaryRef.current) {
            focusSummaryPending.current = false;
            summaryRef.current.focus();
        }
    });

    const next = () => {
        form.validate({
            only: STEP_FIELDS[step],
            onSuccess: () => setStep(STEPS[index + 1]),
            onValidationError: showErrors,
        });
    };

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        if (step !== 'review') {
            next();

            return;
        }

        form.submit({
            preserveScroll: true,
            onSuccess: () => trackGoal(GOALS.quoteSubmitted),
            onError: (submitErrors) => {
                // Turnstile tokens are single-use: get a new one.
                form.setData('turnstile_token', '');
                setTurnstileReset((value) => value + 1);
                const first = Object.keys(submitErrors)[0];
                setStep(first ? stepForField(first) : 'review');
                showErrors();
            },
        });
    };

    const addFiles = (event: ChangeEvent<HTMLInputElement>) => {
        const chosen = Array.from(event.target.files ?? []);
        event.target.value = '';
        const files = [...form.data.attachments, ...chosen];
        const tooBig = chosen.find(
            (file) => megabytes(file.size) > uploads.maxFileMb,
        );
        const total = files.reduce((sum, file) => sum + file.size, 0);

        if (files.length > uploads.maxFiles) {
            setFileError(
                t('site.validation.file_count', { max: uploads.maxFiles }),
            );
        } else if (tooBig) {
            setFileError(
                t('site.validation.file_size', { max: uploads.maxFileMb }),
            );
        } else if (megabytes(total) > uploads.maxTotalMb) {
            setFileError(
                t('site.validation.files_total', { max: uploads.maxTotalMb }),
            );
        } else {
            setFileError(null);
            form.setData('attachments', files);
        }
    };

    const removeFile = (position: number) => {
        form.setData(
            'attachments',
            form.data.attachments.filter((_, i) => i !== position),
        );
        setFileError(null);
    };

    const fieldError = (field: keyof QuoteForm) => errors[field];
    const label = (key: string) => t(`site.quote.fields.${key}`);
    const optionLabel = (list: Option[], value: string) =>
        list.find((option) => option.value === value)?.label ?? '—';

    return (
        <>
            <PageMeta seo={seo} />
            <Section
                tone="paper"
                aria-labelledby="quote-heading"
                spacing="compact"
            >
                <Container width="narrow" className="px-0 sm:px-0 lg:px-0">
                    <div className="flex flex-col gap-3">
                        <Eyebrow>
                            {t('site.quote.step', {
                                current: index + 1,
                                total: STEPS.length,
                            })}
                        </Eyebrow>
                        <Heading as="h1" id="quote-heading" size="h1">
                            {t('site.quote.title')}
                        </Heading>
                        <p className="text-lead text-muted-foreground">
                            {t('site.quote.intro')}
                        </p>
                        {estimate && (
                            <p className="rounded-sm border-l-4 border-gold-500 bg-white p-4">
                                <span className="font-semibold text-heading">
                                    {t('site.estimate.from_estimator')}:
                                </span>{' '}
                                <span className="tabular-nums">
                                    {estimate.display}
                                </span>
                                . {estimate.vatNote}
                                {estimate.summary && (
                                    <span className="mt-1 block text-muted-foreground">
                                        {estimate.summary}
                                    </span>
                                )}
                            </p>
                        )}
                        {similarProject &&
                            form.data.similar_project ===
                                similarProject.slug && (
                                <p className="flex flex-wrap items-center gap-x-3 gap-y-2 rounded-sm border-l-4 border-gold-500 bg-white p-4">
                                    <span>
                                        <span className="font-semibold text-heading">
                                            {t('site.quote.similar')}
                                        </span>{' '}
                                        {similarProject.title}
                                    </span>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        aria-label={t(
                                            'site.quote.similar_remove_label',
                                            { title: similarProject.title },
                                        )}
                                        onClick={() =>
                                            form.setData('similar_project', '')
                                        }
                                    >
                                        {t('site.quote.similar_remove')}
                                    </Button>
                                </p>
                            )}
                    </div>

                    <ol
                        className="mt-8 grid grid-cols-4 gap-2"
                        aria-label={t('site.quote.title')}
                    >
                        {STEPS.map((name, position) => (
                            <li
                                key={name}
                                aria-current={
                                    name === step ? 'step' : undefined
                                }
                                className={cn(
                                    'border-t-4 pt-2 text-xs font-semibold sm:text-sm',
                                    position < index &&
                                        'border-emerald-700 text-emerald-800',
                                    position === index &&
                                        'border-gold-500 text-heading',
                                    position > index &&
                                        'border-charcoal-200 text-muted-foreground',
                                )}
                            >
                                <span className="sr-only">
                                    {t('site.quote.step', {
                                        current: position + 1,
                                        total: STEPS.length,
                                    })}
                                    :{' '}
                                </span>
                                {t(`site.quote.steps.${name}`)}
                            </li>
                        ))}
                    </ol>

                    <noscript>
                        <p className="mt-6 rounded-sm border-l-4 border-warning bg-warning-tint p-4">
                            {t('site.quote.no_js')} {company.phone?.label}{' '}
                            {company.email?.label}
                        </p>
                    </noscript>

                    <div className="mt-8 rounded-sm border bg-white p-5 sm:p-8">
                        <h2
                            ref={headingRef}
                            tabIndex={-1}
                            className="font-heading text-h3 font-bold text-heading focus-visible:outline-none"
                        >
                            {t(`site.quote.steps.${step}`)}
                        </h2>

                        {stepErrors.length > 0 && (
                            <div
                                ref={summaryRef}
                                tabIndex={-1}
                                role="alert"
                                aria-labelledby="error-summary-title"
                                className="mt-5 rounded-sm border-l-4 border-danger bg-danger-tint p-4"
                            >
                                <p
                                    id="error-summary-title"
                                    className="font-semibold text-charcoal-900"
                                >
                                    {t('site.quote.error_summary')}
                                </p>
                                <ul className="mt-2 list-disc pl-5 text-charcoal-900">
                                    {stepErrors.map(([field, message]) => (
                                        <li key={field}>{message}</li>
                                    ))}
                                </ul>
                            </div>
                        )}

                        {step === 'postcode' && (
                            <div className="mt-6">
                                <PostcodeChecker
                                    action="/quote"
                                    label={label('postcode')}
                                    hint={t('site.home.postcode_hint')}
                                    initial={form.data.postcode}
                                    showContinue={false}
                                    onValueChange={(postcode) =>
                                        form.setData('postcode', postcode)
                                    }
                                    onResult={(result) => {
                                        form.setData(
                                            'postcode',
                                            result.postcode,
                                        );
                                        form.clearErrors('postcode');
                                    }}
                                />
                            </div>
                        )}

                        <form
                            onSubmit={submit}
                            noValidate
                            className="mt-6 flex flex-col gap-6"
                        >
                            {step === 'project' && (
                                <>
                                    <FormField
                                        label={label('service')}
                                        error={fieldError('service_id')}
                                        showOptional
                                    >
                                        {(control) => (
                                            <select
                                                {...control}
                                                value={form.data.service_id}
                                                onChange={(event) =>
                                                    form.setData(
                                                        'service_id',
                                                        event.target.value,
                                                    )
                                                }
                                                className={cn(
                                                    fieldClasses,
                                                    'h-12',
                                                )}
                                            >
                                                <option value="">
                                                    {label('service_any')}
                                                </option>
                                                {services.map((service) => (
                                                    <option
                                                        key={service.value}
                                                        value={service.value}
                                                    >
                                                        {service.label}
                                                    </option>
                                                ))}
                                            </select>
                                        )}
                                    </FormField>

                                    <FormField
                                        label={label('description')}
                                        hint={label('description_hint')}
                                        error={fieldError('description')}
                                        required
                                    >
                                        {(control) => (
                                            <Textarea
                                                {...control}
                                                rows={6}
                                                value={form.data.description}
                                                onChange={(event) =>
                                                    form.setData(
                                                        'description',
                                                        event.target.value,
                                                    )
                                                }
                                            />
                                        )}
                                    </FormField>

                                    <ChoiceTileGroup
                                        legend={label('timeframe')}
                                        error={fieldError('timeframe')}
                                        columns={2}
                                    >
                                        {options.timeframes.map((option) => (
                                            <ChoiceTile
                                                key={option.value}
                                                name="timeframe"
                                                value={option.value}
                                                label={option.label}
                                                checked={
                                                    form.data.timeframe ===
                                                    option.value
                                                }
                                                onChange={() =>
                                                    form.setData(
                                                        'timeframe',
                                                        option.value,
                                                    )
                                                }
                                            />
                                        ))}
                                    </ChoiceTileGroup>

                                    <FormField
                                        label={label('budget')}
                                        error={fieldError('budget_band')}
                                        showOptional
                                    >
                                        {(control) => (
                                            <select
                                                {...control}
                                                value={form.data.budget_band}
                                                onChange={(event) =>
                                                    form.setData(
                                                        'budget_band',
                                                        event.target.value,
                                                    )
                                                }
                                                className={cn(
                                                    fieldClasses,
                                                    'h-12',
                                                )}
                                            >
                                                <option value="">
                                                    {label('budget_any')}
                                                </option>
                                                {options.budgetBands.map(
                                                    (option) => (
                                                        <option
                                                            key={option.value}
                                                            value={option.value}
                                                        >
                                                            {option.label}
                                                        </option>
                                                    ),
                                                )}
                                            </select>
                                        )}
                                    </FormField>

                                    <FormField
                                        label={label('attachments')}
                                        hint={t(
                                            'site.quote.fields.attachments_hint',
                                            {
                                                count: uploads.maxFiles,
                                                size: uploads.maxFileMb,
                                                total: uploads.maxTotalMb,
                                            },
                                        )}
                                        error={fileError ?? attachmentErrors[0]}
                                        showOptional
                                    >
                                        {(control) => (
                                            <Input
                                                {...control}
                                                type="file"
                                                multiple
                                                accept={uploads.accept}
                                                onChange={addFiles}
                                                disabled={
                                                    form.data.attachments
                                                        .length >=
                                                    uploads.maxFiles
                                                }
                                                className="h-auto py-2.5 file:mr-3 file:rounded-sm file:border-0 file:bg-emerald-800 file:px-3 file:py-1.5 file:font-semibold file:text-white"
                                            />
                                        )}
                                    </FormField>
                                    {form.data.attachments.length > 0 && (
                                        <ul className="-mt-3 flex flex-col gap-2">
                                            {form.data.attachments.map(
                                                (file, position) => (
                                                    <li
                                                        key={`${file.name}-${position}`}
                                                        className="flex items-center gap-3 rounded-sm border bg-paper px-3 py-2"
                                                    >
                                                        {file.type ===
                                                        'application/pdf' ? (
                                                            <FileText
                                                                aria-hidden
                                                                className="size-5 shrink-0 text-emerald-800"
                                                            />
                                                        ) : (
                                                            <ImageIcon
                                                                aria-hidden
                                                                className="size-5 shrink-0 text-emerald-800"
                                                            />
                                                        )}
                                                        <span className="min-w-0 flex-1 truncate">
                                                            {file.name}
                                                        </span>
                                                        <span className="text-sm text-muted-foreground tabular-nums">
                                                            {megabytes(
                                                                file.size,
                                                            ).toFixed(1)}{' '}
                                                            MB
                                                        </span>
                                                        <Button
                                                            type="button"
                                                            variant="ghost"
                                                            size="icon"
                                                            onClick={() =>
                                                                removeFile(
                                                                    position,
                                                                )
                                                            }
                                                            aria-label={t(
                                                                'site.quote.fields.remove_file',
                                                                {
                                                                    name: file.name,
                                                                },
                                                            )}
                                                        >
                                                            <X aria-hidden />
                                                        </Button>
                                                    </li>
                                                ),
                                            )}
                                        </ul>
                                    )}
                                </>
                            )}

                            {step === 'contact' && (
                                <>
                                    <FormField
                                        label={label('name')}
                                        error={fieldError('name')}
                                        required
                                    >
                                        {(control) => (
                                            <Input
                                                {...control}
                                                autoComplete="name"
                                                value={form.data.name}
                                                onChange={(event) =>
                                                    form.setData(
                                                        'name',
                                                        event.target.value,
                                                    )
                                                }
                                            />
                                        )}
                                    </FormField>
                                    <FormField
                                        label={label('email')}
                                        error={fieldError('email')}
                                        required
                                    >
                                        {(control) => (
                                            <Input
                                                {...control}
                                                type="email"
                                                autoComplete="email"
                                                spellCheck={false}
                                                value={form.data.email}
                                                onChange={(event) =>
                                                    form.setData(
                                                        'email',
                                                        event.target.value,
                                                    )
                                                }
                                            />
                                        )}
                                    </FormField>
                                    <ChoiceTileGroup
                                        legend={label('contact_method')}
                                        error={fieldError(
                                            'preferred_contact_method',
                                        )}
                                        columns={3}
                                    >
                                        {options.contactMethods.map(
                                            (option) => (
                                                <ChoiceTile
                                                    key={option.value}
                                                    name="preferred_contact_method"
                                                    value={option.value}
                                                    label={option.label}
                                                    checked={
                                                        form.data
                                                            .preferred_contact_method ===
                                                        option.value
                                                    }
                                                    onChange={() =>
                                                        form.setData(
                                                            'preferred_contact_method',
                                                            option.value,
                                                        )
                                                    }
                                                />
                                            ),
                                        )}
                                    </ChoiceTileGroup>
                                    <FormField
                                        label={label('phone')}
                                        error={fieldError('phone')}
                                        required={[
                                            'phone',
                                            'whatsapp',
                                        ].includes(
                                            form.data.preferred_contact_method,
                                        )}
                                        showOptional
                                    >
                                        {(control) => (
                                            <Input
                                                {...control}
                                                type="tel"
                                                autoComplete="tel"
                                                value={form.data.phone}
                                                onChange={(event) =>
                                                    form.setData(
                                                        'phone',
                                                        event.target.value,
                                                    )
                                                }
                                            />
                                        )}
                                    </FormField>
                                    <ChoiceTileGroup
                                        legend={label('customer_type')}
                                        error={fieldError('customer_type')}
                                        columns={2}
                                    >
                                        {options.customerTypes.map((option) => (
                                            <ChoiceTile
                                                key={option.value}
                                                name="customer_type"
                                                value={option.value}
                                                label={option.label}
                                                checked={
                                                    form.data.customer_type ===
                                                    option.value
                                                }
                                                onChange={() =>
                                                    form.setData(
                                                        'customer_type',
                                                        option.value,
                                                    )
                                                }
                                            />
                                        ))}
                                    </ChoiceTileGroup>
                                </>
                            )}

                            {step === 'review' && (
                                <>
                                    <dl className="grid gap-x-6 gap-y-3 sm:grid-cols-[auto_1fr]">
                                        {(
                                            [
                                                [
                                                    'postcode',
                                                    form.data.postcode,
                                                    'postcode',
                                                ],
                                                [
                                                    'service',
                                                    optionLabel(
                                                        services,
                                                        form.data.service_id,
                                                    ),
                                                    'project',
                                                ],
                                                [
                                                    'description',
                                                    form.data.description,
                                                    'project',
                                                ],
                                                [
                                                    'attachments',
                                                    form.data.attachments
                                                        .map(
                                                            (file) => file.name,
                                                        )
                                                        .join(', ') || '—',
                                                    'project',
                                                ],
                                                [
                                                    'name',
                                                    form.data.name,
                                                    'contact',
                                                ],
                                                [
                                                    'email',
                                                    form.data.email,
                                                    'contact',
                                                ],
                                                [
                                                    'phone',
                                                    form.data.phone || '—',
                                                    'contact',
                                                ],
                                                [
                                                    'contact_method',
                                                    optionLabel(
                                                        options.contactMethods,
                                                        form.data
                                                            .preferred_contact_method,
                                                    ),
                                                    'contact',
                                                ],
                                            ] as const
                                        ).map(([key, value, target]) => (
                                            <div key={key} className="contents">
                                                <dt className="font-semibold text-heading">
                                                    {label(key)}
                                                </dt>
                                                <dd className="flex items-start justify-between gap-3">
                                                    <span className="min-w-0 break-words whitespace-pre-line">
                                                        {value}
                                                    </span>
                                                    <button
                                                        type="button"
                                                        onClick={() =>
                                                            setStep(target)
                                                        }
                                                        className="inline-flex min-h-6 shrink-0 items-center text-link underline underline-offset-4"
                                                    >
                                                        {t('site.quote.edit')}
                                                        <span className="sr-only">
                                                            {' '}
                                                            {label(key)}
                                                        </span>
                                                    </button>
                                                </dd>
                                            </div>
                                        ))}
                                    </dl>

                                    <div className="flex flex-col gap-4 border-t pt-6">
                                        <div>
                                            <label className="flex items-start gap-3">
                                                <Checkbox
                                                    checked={
                                                        form.data
                                                            .contact_consent
                                                    }
                                                    onCheckedChange={(
                                                        checked,
                                                    ) =>
                                                        form.setData(
                                                            'contact_consent',
                                                            checked === true,
                                                        )
                                                    }
                                                    aria-invalid={
                                                        fieldError(
                                                            'contact_consent',
                                                        )
                                                            ? true
                                                            : undefined
                                                    }
                                                    aria-describedby={
                                                        fieldError(
                                                            'contact_consent',
                                                        )
                                                            ? 'contact-consent-error'
                                                            : undefined
                                                    }
                                                    className="mt-0.5"
                                                />
                                                <span>
                                                    {t(
                                                        'site.quote.fields.contact_consent',
                                                        {
                                                            company:
                                                                company.tradingName,
                                                        },
                                                    )}{' '}
                                                    {privacyHref ? (
                                                        <a
                                                            href={privacyHref}
                                                            className="text-link underline underline-offset-4"
                                                        >
                                                            {t(
                                                                'site.quote.fields.contact_consent_privacy',
                                                            )}
                                                        </a>
                                                    ) : (
                                                        t(
                                                            'site.quote.fields.contact_consent_privacy',
                                                        )
                                                    )}
                                                </span>
                                            </label>
                                            {fieldError('contact_consent') && (
                                                <FieldError id="contact-consent-error">
                                                    {fieldError(
                                                        'contact_consent',
                                                    )}
                                                </FieldError>
                                            )}
                                        </div>
                                        <label className="flex items-start gap-3">
                                            <Checkbox
                                                checked={
                                                    form.data.marketing_consent
                                                }
                                                onCheckedChange={(checked) =>
                                                    form.setData(
                                                        'marketing_consent',
                                                        checked === true,
                                                    )
                                                }
                                                className="mt-0.5"
                                            />
                                            <span>
                                                {t(
                                                    'site.quote.fields.marketing_consent',
                                                )}{' '}
                                                <span className="text-muted-foreground">
                                                    ({t('site.quote.optional')})
                                                </span>
                                            </span>
                                        </label>
                                    </div>

                                    {turnstile.enabled && (
                                        <Turnstile
                                            siteKey={turnstile.siteKey}
                                            resetKey={turnstileReset}
                                            onToken={(token) =>
                                                form.setData(
                                                    'turnstile_token',
                                                    token,
                                                )
                                            }
                                        />
                                    )}
                                </>
                            )}

                            {/* Honeypot: hidden from people and assistive tech; bots tend to fill it. */}
                            <div
                                aria-hidden="true"
                                className="absolute -left-[9999px] h-px w-px overflow-hidden"
                            >
                                <label>
                                    Website
                                    <input
                                        type="text"
                                        name="website"
                                        tabIndex={-1}
                                        autoComplete="off"
                                        value={form.data.website}
                                        onChange={(event) =>
                                            form.setData(
                                                'website',
                                                event.target.value,
                                            )
                                        }
                                    />
                                </label>
                            </div>

                            <div className="flex flex-wrap items-center justify-between gap-3 border-t pt-6">
                                {index > 0 ? (
                                    <Button
                                        type="button"
                                        variant="outline"
                                        onClick={() =>
                                            setStep(STEPS[index - 1])
                                        }
                                    >
                                        {t('site.quote.back')}
                                    </Button>
                                ) : (
                                    <span />
                                )}
                                <Button
                                    type="submit"
                                    size="lg"
                                    disabled={
                                        form.processing || form.validating
                                    }
                                >
                                    {step === 'review'
                                        ? form.processing
                                            ? t('site.quote.sending')
                                            : t('site.quote.submit')
                                        : t('site.quote.next')}
                                </Button>
                            </div>
                        </form>
                    </div>

                    {nextSteps && (
                        <NextSteps steps={nextSteps} className="mt-12" />
                    )}

                    {protection && (
                        <aside
                            aria-labelledby="quote-protection-heading"
                            className="mt-12"
                        >
                            <Heading
                                as="h2"
                                size="h4"
                                id="quote-protection-heading"
                            >
                                {t('site.protection.quote_heading')}
                            </Heading>
                            <ProtectionPanel
                                protection={protection}
                                className="mt-4"
                            />
                        </aside>
                    )}
                </Container>
            </Section>
        </>
    );
}

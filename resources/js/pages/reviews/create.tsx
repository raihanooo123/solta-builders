import { useForm, usePage } from '@inertiajs/react';
import { ImageIcon, X } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import type { ChangeEvent, FormEvent } from 'react';
import { Turnstile } from '@/components/quote/turnstile';
import { StarInput } from '@/components/reviews/star-input';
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
import type { SeoData } from '@/generated/types';
import { useTranslations } from '@/lib/i18n';
import { cn } from '@/lib/utils';

type Option = { value: string; label: string };

type Props = {
    seo: SeoData;
    intro: string;
    firstName: string;
    nameOptions: Option[];
    serviceId: number | null;
    services: Option[];
    formToken: string;
    uploads: {
        maxFiles: number;
        maxFileMb: number;
        maxTotalMb: number;
        accept: string;
    };
    turnstile: { enabled: boolean; siteKey: string };
    privacyHref: string | null;
    action: string;
};

type ReviewForm = {
    rating: number | null;
    body: string;
    service_id: string;
    name_format: string;
    author_location: string;
    photos: File[];
    review_consent: boolean;
    photo_consent: boolean;
    turnstile_token: string;
    website: string;
    form_token: string;
};

const megabytes = (bytes: number) => bytes / (1024 * 1024);

/**
 * The review form behind a customer's personal invite link (noindex). One
 * page; errors are listed in a summary that takes focus. Photos are only
 * sent with photo consent.
 */
export default function ReviewCreate({
    seo,
    intro,
    firstName,
    nameOptions,
    serviceId,
    services,
    formToken,
    uploads,
    turnstile,
    privacyHref,
    action,
}: Props) {
    const t = useTranslations();
    const { company } = usePage().props;
    const [fileError, setFileError] = useState<string | null>(null);
    const [turnstileReset, setTurnstileReset] = useState(0);
    const summaryRef = useRef<HTMLDivElement>(null);
    const focusSummary = useRef(false);

    const form = useForm<ReviewForm>({
        rating: null,
        body: '',
        service_id: serviceId ? String(serviceId) : '',
        name_format: nameOptions[0]?.value ?? 'short',
        author_location: '',
        photos: [],
        review_consent: false,
        photo_consent: false,
        turnstile_token: '',
        website: '',
        form_token: formToken,
    });

    const errors = form.errors as Record<string, string | undefined>;
    const errorList = Object.entries(errors).filter(([, message]) => message);
    const photoErrors = errorList
        .filter(([field]) => field.startsWith('photos'))
        .map(([, message]) => message as string);

    useEffect(() => {
        if (focusSummary.current && summaryRef.current) {
            focusSummary.current = false;
            summaryRef.current.focus();
        }
    });

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        form.transform((data) => ({
            ...data,
            // Photos are only sent with consent to show them.
            photos: data.photo_consent ? data.photos : [],
        }));
        form.post(action, {
            preserveScroll: true,
            onError: () => {
                // Turnstile tokens are single-use: get a new one.
                form.setData('turnstile_token', '');
                setTurnstileReset((value) => value + 1);
                focusSummary.current = true;
            },
        });
    };

    const addFiles = (event: ChangeEvent<HTMLInputElement>) => {
        const chosen = Array.from(event.target.files ?? []);
        event.target.value = '';
        const files = [...form.data.photos, ...chosen];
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
            form.setData('photos', files);
        }
    };

    const removeFile = (position: number) => {
        form.setData(
            'photos',
            form.data.photos.filter((_, i) => i !== position),
        );
        setFileError(null);
    };

    const label = (key: string) => t(`site.reviews.form.${key}`);

    return (
        <>
            <PageMeta seo={seo} />
            <Section
                tone="paper"
                aria-labelledby="review-heading"
                spacing="compact"
            >
                <Container width="narrow" className="px-0 sm:px-0 lg:px-0">
                    <div className="flex flex-col gap-3">
                        <Eyebrow>{company.tradingName}</Eyebrow>
                        <Heading as="h1" id="review-heading" size="h1">
                            {label('title')}
                        </Heading>
                        <p className="text-lead text-muted-foreground">
                            {firstName && (
                                <>
                                    {t('site.reviews.form.hello', {
                                        name: firstName,
                                    })}
                                    .{' '}
                                </>
                            )}
                            {intro}
                        </p>
                    </div>

                    <div className="mt-8 rounded-sm border bg-white p-5 sm:p-8">
                        {errorList.length > 0 && (
                            <div
                                ref={summaryRef}
                                tabIndex={-1}
                                role="alert"
                                aria-labelledby="error-summary-title"
                                className="mb-6 rounded-sm border-l-4 border-danger bg-danger-tint p-4"
                            >
                                <p
                                    id="error-summary-title"
                                    className="font-semibold text-charcoal-900"
                                >
                                    {label('error_summary')}
                                </p>
                                <ul className="mt-2 list-disc pl-5 text-charcoal-900">
                                    {errorList.map(([field, message]) => (
                                        <li key={field}>{message}</li>
                                    ))}
                                </ul>
                            </div>
                        )}

                        <form
                            onSubmit={submit}
                            noValidate
                            className="flex flex-col gap-7"
                        >
                            <StarInput
                                legend={label('rating')}
                                value={form.data.rating}
                                onChange={(value) =>
                                    form.setData('rating', value)
                                }
                                error={errors.rating}
                            />

                            <FormField
                                label={label('body')}
                                hint={label('body_hint')}
                                error={errors.body}
                                required
                            >
                                {(control) => (
                                    <Textarea
                                        {...control}
                                        rows={7}
                                        maxLength={3000}
                                        value={form.data.body}
                                        onChange={(event) =>
                                            form.setData(
                                                'body',
                                                event.target.value,
                                            )
                                        }
                                    />
                                )}
                            </FormField>

                            <FormField
                                label={label('service')}
                                error={errors.service_id}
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
                                        className={cn(fieldClasses, 'h-12')}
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

                            <ChoiceTileGroup
                                legend={label('name_format')}
                                error={errors.name_format}
                                columns={2}
                            >
                                {nameOptions.map((option) => (
                                    <ChoiceTile
                                        key={option.value}
                                        name="name_format"
                                        value={option.value}
                                        label={option.label}
                                        checked={
                                            form.data.name_format ===
                                            option.value
                                        }
                                        onChange={() =>
                                            form.setData(
                                                'name_format',
                                                option.value,
                                            )
                                        }
                                    />
                                ))}
                            </ChoiceTileGroup>

                            <FormField
                                label={label('location')}
                                hint={label('location_hint')}
                                error={errors.author_location}
                                showOptional
                            >
                                {(control) => (
                                    <Input
                                        {...control}
                                        autoComplete="address-level2"
                                        maxLength={80}
                                        value={form.data.author_location}
                                        onChange={(event) =>
                                            form.setData(
                                                'author_location',
                                                event.target.value,
                                            )
                                        }
                                    />
                                )}
                            </FormField>

                            <FormField
                                label={label('photos')}
                                hint={t('site.reviews.form.photos_hint', {
                                    count: uploads.maxFiles,
                                    size: uploads.maxFileMb,
                                })}
                                error={fileError ?? photoErrors[0]}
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
                                            form.data.photos.length >=
                                            uploads.maxFiles
                                        }
                                        className="h-auto py-2.5 file:mr-3 file:rounded-sm file:border-0 file:bg-emerald-800 file:px-3 file:py-1.5 file:font-semibold file:text-white"
                                    />
                                )}
                            </FormField>

                            {form.data.photos.length > 0 && (
                                <>
                                    <ul className="-mt-4 flex flex-col gap-2">
                                        {form.data.photos.map(
                                            (file, position) => (
                                                <li
                                                    key={`${file.name}-${position}`}
                                                    className="flex items-center justify-between gap-3 rounded-sm border bg-paper px-3 py-2 text-sm"
                                                >
                                                    <span className="flex min-w-0 items-center gap-2">
                                                        <ImageIcon
                                                            aria-hidden
                                                            className="size-4 shrink-0 text-muted-foreground"
                                                        />
                                                        <span className="truncate">
                                                            {file.name}
                                                        </span>
                                                    </span>
                                                    <button
                                                        type="button"
                                                        onClick={() =>
                                                            removeFile(position)
                                                        }
                                                        className="inline-flex size-11 shrink-0 items-center justify-center rounded-sm text-muted-foreground hover:text-heading"
                                                        aria-label={t(
                                                            'site.reviews.form.remove_photo',
                                                            {
                                                                name: file.name,
                                                            },
                                                        )}
                                                    >
                                                        <X
                                                            aria-hidden
                                                            className="size-4"
                                                        />
                                                    </button>
                                                </li>
                                            ),
                                        )}
                                    </ul>
                                    <div>
                                        <label className="flex items-start gap-3">
                                            <Checkbox
                                                checked={
                                                    form.data.photo_consent
                                                }
                                                onCheckedChange={(checked) =>
                                                    form.setData(
                                                        'photo_consent',
                                                        checked === true,
                                                    )
                                                }
                                                aria-describedby="photo-consent-hint"
                                                className="mt-0.5"
                                            />
                                            <span>
                                                {t(
                                                    'site.reviews.form.photo_consent',
                                                    {
                                                        company:
                                                            company.tradingName,
                                                    },
                                                )}
                                            </span>
                                        </label>
                                        <p
                                            id="photo-consent-hint"
                                            className="mt-1 pl-8 text-sm text-muted-foreground"
                                        >
                                            {label('photo_consent_hint')}
                                        </p>
                                    </div>
                                </>
                            )}

                            <div className="flex flex-col gap-4 border-t pt-6">
                                <div>
                                    <label className="flex items-start gap-3">
                                        <Checkbox
                                            checked={form.data.review_consent}
                                            onCheckedChange={(checked) =>
                                                form.setData(
                                                    'review_consent',
                                                    checked === true,
                                                )
                                            }
                                            aria-invalid={
                                                errors.review_consent
                                                    ? true
                                                    : undefined
                                            }
                                            aria-describedby={
                                                errors.review_consent
                                                    ? 'review-consent-error'
                                                    : undefined
                                            }
                                            className="mt-0.5"
                                        />
                                        <span>
                                            {t(
                                                'site.reviews.form.review_consent',
                                                {
                                                    company:
                                                        company.tradingName,
                                                },
                                            )}{' '}
                                            {privacyHref && (
                                                <a
                                                    href={privacyHref}
                                                    className="text-link underline underline-offset-4"
                                                >
                                                    {label('privacy')}
                                                </a>
                                            )}
                                        </span>
                                    </label>
                                    {errors.review_consent && (
                                        <FieldError id="review-consent-error">
                                            {errors.review_consent}
                                        </FieldError>
                                    )}
                                </div>
                            </div>

                            {turnstile.enabled && (
                                <Turnstile
                                    siteKey={turnstile.siteKey}
                                    resetKey={turnstileReset}
                                    onToken={(token) =>
                                        form.setData('turnstile_token', token)
                                    }
                                />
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

                            <div className="flex justify-end border-t pt-6">
                                <Button
                                    type="submit"
                                    size="lg"
                                    disabled={form.processing}
                                >
                                    {form.processing
                                        ? label('sending')
                                        : label('submit')}
                                </Button>
                            </div>
                        </form>
                    </div>
                </Container>
            </Section>
        </>
    );
}

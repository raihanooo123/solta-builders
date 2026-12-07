import { useForm, usePage } from '@inertiajs/react';
import { CheckCircle2, PhoneCall } from 'lucide-react';
import { useEffect, useId, useRef, useState } from 'react';
import type { FormEvent } from 'react';
import { NextSteps } from '@/components/enquiries/next-steps';
import { Turnstile } from '@/components/quote/turnstile';
import { ChoiceTile, ChoiceTileGroup } from '@/components/site/choice-tile';
import { FieldError, FormField } from '@/components/site/form-field';
import { Heading } from '@/components/site/heading';
import { Section } from '@/components/site/section';
import { SectionHeader } from '@/components/site/section-header';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input, fieldClasses } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import type {
    CallbackSectionData,
    ProcessSectionData,
} from '@/generated/types';
import { useTranslations } from '@/lib/i18n';
import { cn } from '@/lib/utils';

/** The per-visit parts of the form, sent by the contact page (not cached). */
export type CallbackFormProps = {
    formToken: string;
    turnstile: { enabled: boolean; siteKey: string };
    privacyHref: string | null;
    /** Set once a request has been sent: the confirmation replaces the form. */
    reference: string | null;
    nextSteps: ProcessSectionData | null;
};

type CallbackForm = {
    name: string;
    phone: string;
    slot: string;
    service_id: string;
    postcode: string;
    note: string;
    contact_consent: boolean;
    turnstile_token: string;
    website: string;
    form_token: string;
};

/**
 * "Request a callback" on /contact: name, phone and a time from Site
 * settings. Saved as a callback lead; the reference is shown in place.
 */
export function CallbackSection({ section }: { section: CallbackSectionData }) {
    const t = useTranslations();
    const id = useId();
    const { callback, company } = usePage<{
        callback: CallbackFormProps | null;
    }>().props;
    const [turnstileReset, setTurnstileReset] = useState(0);
    const [sentSlot, setSentSlot] = useState('');
    const doneRef = useRef<HTMLHeadingElement>(null);

    const form = useForm<CallbackForm>({
        name: '',
        phone: '',
        slot: '',
        service_id: '',
        postcode: '',
        note: '',
        contact_consent: false,
        turnstile_token: '',
        website: '',
        form_token: callback?.formToken ?? '',
    });
    const errors = form.errors as Record<string, string | undefined>;
    const reference = callback?.reference ?? null;

    useEffect(() => {
        if (reference) {
            doneRef.current?.focus();
        }
    }, [reference]);

    if (!callback) {
        return null;
    }

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        form.post('/callback', {
            preserveScroll: true,
            onSuccess: () => {
                setSentSlot(form.data.slot);
                form.reset();
            },
            onError: () => setTurnstileReset((value) => value + 1),
        });
    };

    return (
        <Section
            id="callback"
            tone="white"
            aria-labelledby="callback-heading"
            className="scroll-mt-24"
        >
            <div className="grid gap-10 lg:grid-cols-12">
                <div className="lg:col-span-5">
                    <SectionHeader
                        id="callback-heading"
                        eyebrow={section.eyebrow}
                        title={section.heading}
                        intro={section.intro}
                    />
                </div>

                <div className="lg:col-span-7">
                    {reference ? (
                        <div
                            role="status"
                            className="flex flex-col gap-4 rounded-sm border bg-white p-5 sm:p-8"
                        >
                            <CheckCircle2
                                aria-hidden
                                className="size-10 text-success"
                            />
                            <Heading
                                as="h3"
                                size="h3"
                                ref={doneRef}
                                tabIndex={-1}
                                className="outline-none"
                            >
                                {t('site.callback.done_heading')}
                            </Heading>
                            <p className="text-lead">
                                {t('site.callback.reference')}:{' '}
                                <strong
                                    data-testid="callback-reference"
                                    className="font-heading text-heading tabular-nums"
                                >
                                    {reference}
                                </strong>
                            </p>
                            {sentSlot && (
                                <p className="text-muted-foreground">
                                    {t('site.callback.done_body', {
                                        slot: sentSlot.toLowerCase(),
                                    })}
                                </p>
                            )}
                            {callback.nextSteps && (
                                <NextSteps
                                    steps={callback.nextSteps}
                                    headingLevel="h3"
                                    className="border-0 p-0 sm:p-0"
                                />
                            )}
                        </div>
                    ) : (
                        <form
                            onSubmit={submit}
                            noValidate
                            className="relative flex flex-col gap-6 rounded-sm border bg-white p-5 sm:p-8"
                        >
                            <div className="grid gap-6 sm:grid-cols-2">
                                <FormField
                                    label={t('site.callback.fields.name')}
                                    error={errors.name}
                                    required
                                >
                                    {(control) => (
                                        <Input
                                            {...control}
                                            name="name"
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
                                    label={t('site.callback.fields.phone')}
                                    error={errors.phone}
                                    required
                                >
                                    {(control) => (
                                        <Input
                                            {...control}
                                            name="phone"
                                            type="tel"
                                            autoComplete="tel"
                                            inputMode="tel"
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
                            </div>

                            <ChoiceTileGroup
                                legend={t('site.callback.fields.slot')}
                                error={errors.slot}
                                columns={section.slots.length >= 3 ? 3 : 2}
                            >
                                {section.slots.map((slot) => (
                                    <ChoiceTile
                                        key={slot}
                                        name={`${id}-slot`}
                                        value={slot}
                                        label={slot}
                                        checked={form.data.slot === slot}
                                        onChange={() =>
                                            form.setData('slot', slot)
                                        }
                                    />
                                ))}
                            </ChoiceTileGroup>

                            <div className="grid gap-6 sm:grid-cols-2">
                                {section.services.length > 0 && (
                                    <FormField
                                        label={t(
                                            'site.callback.fields.service',
                                        )}
                                        error={errors.service_id}
                                        showOptional
                                    >
                                        {(control) => (
                                            <select
                                                {...control}
                                                name="service_id"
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
                                                    {t(
                                                        'site.callback.fields.service_any',
                                                    )}
                                                </option>
                                                {section.services.map(
                                                    (service) => (
                                                        <option
                                                            key={service.value}
                                                            value={
                                                                service.value
                                                            }
                                                        >
                                                            {service.label}
                                                        </option>
                                                    ),
                                                )}
                                            </select>
                                        )}
                                    </FormField>
                                )}
                                <FormField
                                    label={t('site.callback.fields.postcode')}
                                    error={errors.postcode}
                                    showOptional
                                >
                                    {(control) => (
                                        <Input
                                            {...control}
                                            name="postcode"
                                            autoComplete="postal-code"
                                            value={form.data.postcode}
                                            onChange={(event) =>
                                                form.setData(
                                                    'postcode',
                                                    event.target.value,
                                                )
                                            }
                                            className="max-w-48 uppercase"
                                        />
                                    )}
                                </FormField>
                            </div>

                            <FormField
                                label={t('site.callback.fields.note')}
                                error={errors.note}
                                showOptional
                            >
                                {(control) => (
                                    <Textarea
                                        {...control}
                                        name="note"
                                        rows={3}
                                        maxLength={1000}
                                        value={form.data.note}
                                        onChange={(event) =>
                                            form.setData(
                                                'note',
                                                event.target.value,
                                            )
                                        }
                                    />
                                )}
                            </FormField>

                            <div>
                                <label className="flex items-start gap-3">
                                    <Checkbox
                                        checked={form.data.contact_consent}
                                        onCheckedChange={(checked) =>
                                            form.setData(
                                                'contact_consent',
                                                checked === true,
                                            )
                                        }
                                        aria-invalid={
                                            errors.contact_consent
                                                ? true
                                                : undefined
                                        }
                                        aria-describedby={
                                            errors.contact_consent
                                                ? `${id}-consent-error`
                                                : undefined
                                        }
                                        className="mt-0.5"
                                    />
                                    <span>
                                        {t(
                                            'site.callback.fields.contact_consent',
                                            { company: company.tradingName },
                                        )}{' '}
                                        {callback.privacyHref ? (
                                            <a
                                                href={callback.privacyHref}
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
                                {errors.contact_consent && (
                                    <FieldError id={`${id}-consent-error`}>
                                        {errors.contact_consent}
                                    </FieldError>
                                )}
                            </div>

                            {callback.turnstile.enabled && (
                                <Turnstile
                                    siteKey={callback.turnstile.siteKey}
                                    resetKey={turnstileReset}
                                    onToken={(token) =>
                                        form.setData('turnstile_token', token)
                                    }
                                />
                            )}
                            {(errors.turnstile_token ||
                                errors.form_token ||
                                errors.website) && (
                                <FieldError>
                                    {errors.turnstile_token ??
                                        errors.form_token ??
                                        errors.website}
                                </FieldError>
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

                            <div>
                                <Button
                                    type="submit"
                                    size="lg"
                                    disabled={form.processing}
                                >
                                    <PhoneCall aria-hidden />
                                    {form.processing
                                        ? t('site.callback.sending')
                                        : t('site.callback.submit')}
                                </Button>
                            </div>
                        </form>
                    )}
                </div>
            </div>
        </Section>
    );
}

import { useHttp } from '@inertiajs/react';
import { ChevronDown, Mail } from 'lucide-react';
import { useId, useState } from 'react';
import type { FormEvent } from 'react';
import { Turnstile } from '@/components/quote/turnstile';
import { FieldError, FormField } from '@/components/site/form-field';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { useTranslations } from '@/lib/i18n';

type EmailForm = {
    token: string;
    email: string;
    consent: boolean;
    turnstile_token: string;
    website: string;
};

/**
 * "Email me this estimate": sends the shown estimate once. The address is
 * not kept and no enquiry is created.
 */
export function EstimateEmail({
    endpoint,
    token,
    turnstileSiteKey,
}: {
    endpoint: string;
    token: string;
    turnstileSiteKey: string | null;
}) {
    const t = useTranslations();
    const id = useId();
    const [open, setOpen] = useState(false);
    const [sent, setSent] = useState<string | null>(null);
    const [turnstileReset, setTurnstileReset] = useState(0);
    const http = useHttp<EmailForm, { message: string }>({
        token,
        email: '',
        consent: false,
        turnstile_token: '',
        website: '',
    });
    const errors = http.errors as Record<string, string | undefined>;

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        http.post(endpoint)
            .then((response) => setSent(response.message))
            .catch(() => setTurnstileReset((value) => value + 1));
    };

    return (
        <div className="border-t border-rule pt-4">
            <button
                type="button"
                aria-expanded={open}
                aria-controls={`${id}-panel`}
                onClick={() => setOpen((value) => !value)}
                className="flex min-h-11 items-center gap-2 font-semibold text-white underline-offset-4 hover:underline"
            >
                <Mail aria-hidden className="size-4" />
                {t('site.estimate.email.toggle')}
                <ChevronDown
                    aria-hidden
                    className={`size-4 transition-transform motion-reduce:transition-none ${open ? 'rotate-180' : ''}`}
                />
            </button>
            <div id={`${id}-panel`} hidden={!open} className="mt-3">
                {sent ? (
                    <p role="status" className="font-semibold text-white">
                        {sent}
                    </p>
                ) : (
                    <form
                        onSubmit={submit}
                        noValidate
                        className="relative flex flex-col gap-4"
                    >
                        <p className="text-sm text-muted-foreground">
                            {t('site.estimate.email.intro')}
                        </p>
                        <FormField
                            label={t('site.estimate.email.field')}
                            error={errors.email}
                            required
                        >
                            {(control) => (
                                <Input
                                    {...control}
                                    type="email"
                                    name="email"
                                    autoComplete="email"
                                    value={http.data.email}
                                    onChange={(event) =>
                                        http.setData(
                                            'email',
                                            event.target.value,
                                        )
                                    }
                                />
                            )}
                        </FormField>
                        <div>
                            <label className="flex items-start gap-3 text-white">
                                <Checkbox
                                    checked={http.data.consent}
                                    onCheckedChange={(checked) =>
                                        http.setData(
                                            'consent',
                                            checked === true,
                                        )
                                    }
                                    aria-invalid={
                                        errors.consent ? true : undefined
                                    }
                                    aria-describedby={
                                        errors.consent
                                            ? `${id}-consent-error`
                                            : undefined
                                    }
                                    className="mt-0.5"
                                />
                                <span>{t('site.estimate.email.consent')}</span>
                            </label>
                            {errors.consent && (
                                <FieldError id={`${id}-consent-error`}>
                                    {errors.consent}
                                </FieldError>
                            )}
                        </div>
                        {turnstileSiteKey && (
                            <Turnstile
                                siteKey={turnstileSiteKey}
                                resetKey={turnstileReset}
                                onToken={(value) =>
                                    http.setData('turnstile_token', value)
                                }
                            />
                        )}
                        {(errors.turnstile_token ||
                            errors.token ||
                            errors.website) && (
                            <FieldError>
                                {errors.turnstile_token ??
                                    errors.token ??
                                    errors.website}
                            </FieldError>
                        )}
                        {/* Honeypot: hidden from people and assistive tech. */}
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
                                    value={http.data.website}
                                    onChange={(event) =>
                                        http.setData(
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
                                variant="secondary"
                                disabled={http.processing}
                            >
                                {http.processing
                                    ? t('site.estimate.email.sending')
                                    : t('site.estimate.email.submit')}
                            </Button>
                        </div>
                    </form>
                )}
            </div>
        </div>
    );
}

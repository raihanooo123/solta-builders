import { Link, useHttp } from '@inertiajs/react';
import { CheckCircle2, Info, XCircle } from 'lucide-react';
import { useId, useState } from 'react';
import type { FormEvent } from 'react';
import { FieldError } from '@/components/site/form-field';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useEnquiryContext } from '@/lib/enquiry-context';
import { useTranslations } from '@/lib/i18n';
import { cn } from '@/lib/utils';

export type CoverageResponse = {
    postcode: string;
    outcome: 'covered' | 'on_request' | 'not_covered';
    message: string;
    quoteHref: string;
    /** Where postcodes.io placed it (for the coverage map); null if unknown. */
    latitude: number | null;
    longitude: number | null;
};

/**
 * Checks a postcode against the coverage rules and shows the result in place.
 * Without JavaScript the form still works: it opens the quote form with the
 * postcode filled in.
 */
export function PostcodeChecker({
    action,
    label,
    hint,
    initial = '',
    showContinue = true,
    onResult,
    onValueChange,
}: {
    action: string;
    label?: string;
    hint?: string;
    initial?: string;
    /** Show the "Continue to your quote" link with the result. */
    showContinue?: boolean;
    onResult?: (result: CoverageResponse) => void;
    /** Called as the postcode is typed (the quote form keeps it in sync). */
    onValueChange?: (postcode: string) => void;
}) {
    const t = useTranslations();
    const id = useId();
    const [result, setResult] = useState<CoverageResponse | null>(null);
    // A checked postcode goes into the WhatsApp message on this page only.
    useEnquiryContext({ postcode: result?.postcode ?? null });
    const http = useHttp<{ postcode: string }, CoverageResponse>({
        postcode: initial,
    });

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        setResult(null);
        http.post('/coverage-check')
            .then((response) => {
                setResult(response);
                onResult?.(response);
            })
            .catch(() => undefined);
    };

    const Icon =
        result?.outcome === 'covered'
            ? CheckCircle2
            : result?.outcome === 'not_covered'
              ? XCircle
              : Info;

    return (
        <form action={action} method="get" onSubmit={submit} noValidate>
            <div className="flex flex-col gap-2">
                <Label htmlFor={`${id}-postcode`}>
                    {label ?? t('site.coverage.label')}
                </Label>
                {hint && (
                    <p
                        id={`${id}-hint`}
                        className="text-sm text-muted-foreground"
                    >
                        {hint}
                    </p>
                )}
                <div className="flex gap-2">
                    <Input
                        id={`${id}-postcode`}
                        name="postcode"
                        value={http.data.postcode}
                        onChange={(event) => {
                            http.setData('postcode', event.target.value);
                            onValueChange?.(event.target.value);
                        }}
                        autoComplete="postal-code"
                        autoCapitalize="characters"
                        spellCheck={false}
                        aria-describedby={
                            [
                                hint ? `${id}-hint` : '',
                                http.errors.postcode ? `${id}-error` : '',
                            ]
                                .filter(Boolean)
                                .join(' ') || undefined
                        }
                        aria-invalid={http.errors.postcode ? true : undefined}
                        className="min-w-0 flex-1 uppercase placeholder:normal-case"
                    />
                    <Button
                        type="submit"
                        variant="secondary"
                        disabled={http.processing}
                    >
                        {http.processing
                            ? t('site.quote.checking')
                            : t('site.home.postcode_submit')}
                    </Button>
                </div>
                {http.errors.postcode && (
                    <FieldError id={`${id}-error`}>
                        {http.errors.postcode}
                    </FieldError>
                )}
            </div>

            <div role="status" aria-live="polite" className="mt-4 empty:hidden">
                {result && (
                    <div
                        className={cn(
                            'flex flex-col gap-3 rounded-sm border-l-4 p-4 text-charcoal-900',
                            result.outcome === 'covered' &&
                                'border-success bg-success-tint [&_svg]:text-success',
                            result.outcome === 'on_request' &&
                                'border-warning bg-warning-tint [&_svg]:text-warning',
                            result.outcome === 'not_covered' &&
                                'border-danger bg-danger-tint [&_svg]:text-danger',
                        )}
                    >
                        <p className="flex gap-2">
                            <Icon
                                aria-hidden
                                className="mt-0.5 size-5 shrink-0"
                            />
                            <span>
                                <span className="sr-only">
                                    {t('site.coverage.result', {
                                        postcode: result.postcode,
                                    })}
                                    :{' '}
                                </span>
                                {result.message}
                            </span>
                        </p>
                        {showContinue && result.outcome !== 'not_covered' && (
                            <Link
                                href={result.quoteHref}
                                className="font-semibold underline underline-offset-4"
                            >
                                {t('site.coverage.continue')}
                            </Link>
                        )}
                    </div>
                )}
            </div>
        </form>
    );
}

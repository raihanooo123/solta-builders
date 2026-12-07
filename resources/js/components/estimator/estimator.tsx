import { Link, useHttp } from '@inertiajs/react';
import { Calculator } from 'lucide-react';
import { useEffect, useId, useRef, useState } from 'react';
import type { FormEvent } from 'react';
import { ChoiceTile, ChoiceTileGroup } from '@/components/site/choice-tile';
import { FormField } from '@/components/site/form-field';
import { Prose } from '@/components/site/prose';
import { Button } from '@/components/ui/button';
import { Input, fieldClasses } from '@/components/ui/input';
import { CostBreakdown } from './cost-breakdown';
import type { BreakdownPart } from './cost-breakdown';
import { EstimateEmail } from './estimate-email';
import { MeasureHelper } from './measure-helper';
import type { EstimatorData, EstimatorServiceData } from '@/generated/types';
import { GOALS, useTrackGoal } from '@/lib/analytics';
import { useEnquiryContext } from '@/lib/enquiry-context';
import { useTranslations } from '@/lib/i18n';
import { cn } from '@/lib/utils';

type EstimateResponse = {
    low: number;
    high: number;
    display: string;
    vatNote: string;
    breakdown: BreakdownPart[];
    token: string;
    quoteHref: string;
};

type EstimateForm = {
    service_id: string;
    quantity: string;
    finish: string;
    extras: string[];
};

/**
 * The cost estimator. Prices are calculated on the server (one source of
 * truth, rounded to avoid false precision); the result is announced in a live
 * region and carries the estimate into the quote form.
 */
export function Estimator({
    estimator,
    fixedServiceId,
    initialServiceId,
    subheadingLevel = 'h3',
}: {
    estimator: EstimatorData;
    /** Service pages: estimate this service only (no service picker). */
    fixedServiceId?: number;
    initialServiceId?: number | null;
    /** Level of the "What this assumes" heading: h2 directly under a page H1. */
    subheadingLevel?: 'h2' | 'h3';
}) {
    const t = useTranslations();
    const trackGoal = useTrackGoal();
    const id = useId();
    const Subheading = subheadingLevel;
    const startId =
        fixedServiceId ?? initialServiceId ?? estimator.services[0]?.serviceId;
    const [result, setResult] = useState<EstimateResponse | null>(null);
    const resultRef = useRef<HTMLDivElement>(null);

    // On phones the result sits below the form: bring it into view (it is
    // also announced by the live region). No animation for reduced motion.
    useEffect(() => {
        if (!result || !resultRef.current) {
            return;
        }

        const reduced = window.matchMedia(
            '(prefers-reduced-motion: reduce)',
        ).matches;
        resultRef.current.scrollIntoView({
            block: 'nearest',
            behavior: reduced ? 'auto' : 'smooth',
        });
    }, [result]);
    const http = useHttp<EstimateForm, EstimateResponse>({
        service_id: startId ? String(startId) : '',
        quantity: '',
        finish:
            estimator.services.find((service) => service.serviceId === startId)
                ?.finishes[0]?.key ?? '',
        extras: [],
    });

    const service: EstimatorServiceData | undefined = estimator.services.find(
        (option) => String(option.serviceId) === http.data.service_id,
    );
    const errors = http.errors as Record<string, string | undefined>;
    useEnquiryContext({ service: service?.name ?? null });

    const update = (changes: Partial<EstimateForm>) => {
        http.setData((data) => ({ ...data, ...changes }));
        setResult(null);
    };

    const chooseService = (serviceId: string) => {
        const next = estimator.services.find(
            (option) => String(option.serviceId) === serviceId,
        );
        update({
            service_id: serviceId,
            quantity: '',
            finish: next?.finishes[0]?.key ?? '',
            extras: [],
        });
        http.clearErrors();
    };

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        setResult(null);
        http.post(estimator.endpoint)
            .then((response) => {
                setResult(response);
                trackGoal(GOALS.estimateCalculated);
            })
            .catch(() => undefined);
    };

    if (estimator.services.length === 0) {
        return null;
    }

    return (
        <div className="grid gap-8 lg:grid-cols-12">
            <form
                onSubmit={submit}
                noValidate
                className="flex flex-col gap-6 rounded-sm border bg-white p-5 sm:p-8 lg:col-span-7"
            >
                {fixedServiceId === undefined && (
                    <FormField
                        label={t('site.estimate.service')}
                        error={errors.service_id}
                        required
                    >
                        {(control) => (
                            <select
                                {...control}
                                value={http.data.service_id}
                                onChange={(event) =>
                                    chooseService(event.target.value)
                                }
                                className={cn(fieldClasses, 'h-12')}
                            >
                                {estimator.services.map((option) => (
                                    <option
                                        key={option.serviceId}
                                        value={option.serviceId}
                                    >
                                        {option.name}
                                    </option>
                                ))}
                            </select>
                        )}
                    </FormField>
                )}

                {service?.quantityLabel && (
                    <FormField
                        label={`${service.quantityLabel} (${service.quantityUnit})`}
                        hint={`${service.minQuantity}–${service.maxQuantity} ${service.quantityUnit}`}
                        error={errors.quantity}
                        required
                    >
                        {(control) => (
                            <Input
                                {...control}
                                type="number"
                                inputMode="decimal"
                                min={service.minQuantity ?? undefined}
                                max={service.maxQuantity ?? undefined}
                                step="any"
                                value={http.data.quantity}
                                onChange={(event) =>
                                    update({ quantity: event.target.value })
                                }
                                className="max-w-48"
                            />
                        )}
                    </FormField>
                )}

                {service &&
                    (service.unit === 'sqm' || service.unit === 'linear_m') && (
                        <MeasureHelper
                            key={service.serviceId}
                            unit={service.unit}
                            unitLabel={service.quantityUnit ?? ''}
                            onUse={(total) => update({ quantity: total })}
                        />
                    )}

                {service && service.finishes.length > 0 && (
                    <ChoiceTileGroup
                        legend={t('site.estimate.finish')}
                        error={errors.finish}
                        columns={service.finishes.length >= 3 ? 3 : 2}
                    >
                        {service.finishes.map((finish) => (
                            <ChoiceTile
                                key={finish.key}
                                name={`${id}-finish`}
                                value={finish.key}
                                label={finish.label}
                                description={finish.description}
                                checked={http.data.finish === finish.key}
                                onChange={() => update({ finish: finish.key })}
                            />
                        ))}
                    </ChoiceTileGroup>
                )}

                {service && service.extras.length > 0 && (
                    <ChoiceTileGroup
                        legend={`${t('site.estimate.extras')} (${t('site.quote.optional')})`}
                        error={errors.extras}
                        columns={2}
                    >
                        {service.extras.map((extra) => (
                            <ChoiceTile
                                key={extra.key}
                                type="checkbox"
                                name={`${id}-extras`}
                                value={extra.key}
                                label={extra.label}
                                checked={http.data.extras.includes(extra.key)}
                                onChange={(event) =>
                                    update({
                                        extras: event.target.checked
                                            ? [...http.data.extras, extra.key]
                                            : http.data.extras.filter(
                                                  (key) => key !== extra.key,
                                              ),
                                    })
                                }
                            />
                        ))}
                    </ChoiceTileGroup>
                )}

                <div>
                    <Button type="submit" size="lg" disabled={http.processing}>
                        <Calculator aria-hidden />
                        {http.processing
                            ? t('site.estimate.calculating')
                            : t('site.estimate.calculate')}
                    </Button>
                </div>
            </form>

            <div className="lg:col-span-5">
                <div
                    ref={resultRef}
                    role="status"
                    aria-live="polite"
                    className="scroll-mb-24 lg:sticky lg:top-24"
                >
                    {result && (
                        <div className="tone-emerald flex flex-col gap-4 rounded-sm p-6 sm:p-8">
                            <p className="text-sm font-semibold tracking-[0.12em] text-accent-text uppercase">
                                {t('site.estimate.result')}
                            </p>
                            <p className="font-heading text-h2 font-bold text-white tabular-nums">
                                {result.display}
                            </p>
                            <p className="font-semibold text-white">
                                {result.vatNote}
                            </p>
                            <CostBreakdown parts={result.breakdown} />
                            <p className="text-muted-foreground">
                                {estimator.disclaimer}
                            </p>
                            <div>
                                <Button asChild size="lg">
                                    <Link href={result.quoteHref}>
                                        {t('site.estimate.get_quote')}
                                    </Link>
                                </Button>
                            </div>
                        </div>
                    )}
                </div>
                {/* Outside the live region, so typing is not announced. */}
                {result && (
                    <div className="tone-emerald mt-px rounded-sm px-6 pb-6 sm:px-8 sm:pb-8">
                        <EstimateEmail
                            key={result.token}
                            endpoint={estimator.emailEndpoint}
                            token={result.token}
                            turnstileSiteKey={estimator.turnstileSiteKey}
                        />
                    </div>
                )}
                {service?.notesHtml && (
                    <div className="mt-6">
                        <Subheading className="mb-2 font-heading text-h4 font-semibold text-heading">
                            {t('site.estimate.assumptions')}
                        </Subheading>
                        <Prose html={service.notesHtml} className="text-sm" />
                    </div>
                )}
            </div>
        </div>
    );
}

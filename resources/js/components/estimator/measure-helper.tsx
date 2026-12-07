import { ChevronDown } from 'lucide-react';
import { useId, useState } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useTranslations } from '@/lib/i18n';

const AREAS = 3;

type Row = { length: string; width: string };

const parse = (value: string): number => {
    const number = Number.parseFloat(value.replace(',', '.'));

    return Number.isFinite(number) && number > 0 ? number : 0;
};

/**
 * "Work it out from measurements": up to three rectangles added up for m²
 * rules, or up to three lengths for linear-metre rules. The total fills in
 * the size field; nothing is sent anywhere.
 */
export function MeasureHelper({
    unit,
    unitLabel,
    onUse,
}: {
    unit: 'sqm' | 'linear_m';
    unitLabel: string;
    onUse: (total: string) => void;
}) {
    const t = useTranslations();
    const id = useId();
    const [open, setOpen] = useState(false);
    const [rows, setRows] = useState<Row[]>(
        Array.from({ length: AREAS }, () => ({ length: '', width: '' })),
    );
    const area = unit === 'sqm';
    const total =
        Math.round(
            rows.reduce(
                (sum, row) =>
                    sum +
                    (area
                        ? parse(row.length) * parse(row.width)
                        : parse(row.length)),
                0,
            ) * 100,
        ) / 100;

    const update = (index: number, changes: Partial<Row>) =>
        setRows((current) =>
            current.map((row, i) =>
                i === index ? { ...row, ...changes } : row,
            ),
        );

    return (
        <div className="rounded-sm border border-dashed p-4">
            <button
                type="button"
                aria-expanded={open}
                aria-controls={`${id}-panel`}
                onClick={() => setOpen((value) => !value)}
                className="flex min-h-11 items-center gap-2 font-semibold text-link underline-offset-4 hover:underline"
            >
                <ChevronDown
                    aria-hidden
                    className={`size-4 transition-transform motion-reduce:transition-none ${open ? 'rotate-180' : ''}`}
                />
                {t('site.estimate.helper.toggle')}
            </button>

            <div id={`${id}-panel`} hidden={!open} className="mt-3">
                <p className="text-sm text-muted-foreground">
                    {area
                        ? t('site.estimate.helper.sqm_intro')
                        : t('site.estimate.helper.linear_m_intro')}
                </p>
                <div className="mt-4 flex flex-col gap-4">
                    {rows.map((row, index) =>
                        area ? (
                            <fieldset
                                key={index}
                                className="flex flex-wrap items-end gap-3"
                            >
                                <legend className="mb-2 text-sm font-semibold">
                                    {t('site.estimate.helper.area', {
                                        number: index + 1,
                                    })}
                                </legend>
                                <div className="flex flex-col gap-1">
                                    <Label htmlFor={`${id}-l${index}`}>
                                        {t('site.estimate.helper.length')}
                                    </Label>
                                    <Input
                                        id={`${id}-l${index}`}
                                        type="number"
                                        inputMode="decimal"
                                        min={0}
                                        step="any"
                                        value={row.length}
                                        onChange={(event) =>
                                            update(index, {
                                                length: event.target.value,
                                            })
                                        }
                                        className="w-28"
                                    />
                                </div>
                                <span aria-hidden className="pb-3">
                                    ×
                                </span>
                                <div className="flex flex-col gap-1">
                                    <Label htmlFor={`${id}-w${index}`}>
                                        {t('site.estimate.helper.width')}
                                    </Label>
                                    <Input
                                        id={`${id}-w${index}`}
                                        type="number"
                                        inputMode="decimal"
                                        min={0}
                                        step="any"
                                        value={row.width}
                                        onChange={(event) =>
                                            update(index, {
                                                width: event.target.value,
                                            })
                                        }
                                        className="w-28"
                                    />
                                </div>
                            </fieldset>
                        ) : (
                            <div key={index} className="flex flex-col gap-1">
                                <Label htmlFor={`${id}-l${index}`}>
                                    {t('site.estimate.helper.run', {
                                        number: index + 1,
                                    })}
                                </Label>
                                <Input
                                    id={`${id}-l${index}`}
                                    type="number"
                                    inputMode="decimal"
                                    min={0}
                                    step="any"
                                    value={row.length}
                                    onChange={(event) =>
                                        update(index, {
                                            length: event.target.value,
                                        })
                                    }
                                    className="w-28"
                                />
                            </div>
                        ),
                    )}
                </div>
                <div className="mt-4 flex flex-wrap items-center gap-4">
                    <p
                        aria-live="polite"
                        className="font-semibold tabular-nums"
                    >
                        {t('site.estimate.helper.total', {
                            total: `${total} ${unitLabel}`,
                        })}
                    </p>
                    <Button
                        type="button"
                        variant="outline"
                        disabled={total <= 0}
                        onClick={() => onUse(String(total))}
                    >
                        {t('site.estimate.helper.use')}
                    </Button>
                </div>
            </div>
        </div>
    );
}

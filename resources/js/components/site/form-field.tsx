import { useId } from 'react';
import type { ReactNode } from 'react';
import { Label } from '@/components/ui/label';
import { useTranslations } from '@/lib/i18n';
import { cn } from '@/lib/utils';

export type FieldControlProps = {
    id: string;
    'aria-describedby'?: string;
    'aria-invalid'?: true;
    'aria-required'?: true;
};

type FormFieldProps = {
    label: ReactNode;
    /** Shown under the label; linked to the control with aria-describedby. */
    hint?: ReactNode;
    error?: string;
    required?: boolean;
    /** Marks optional fields in the label instead of required ones. */
    showOptional?: boolean;
    id?: string;
    className?: string;
    /** Render the control, spreading the given props onto it. */
    children: (control: FieldControlProps) => ReactNode;
};

/**
 * Label, hint, control and error with the accessibility wiring done:
 * the label targets the control, and hint and error are announced with it.
 *
 * <FormField label="Postcode" error={errors.postcode}>
 *     {(control) => <Input {...control} name="postcode" autoComplete="postal-code" />}
 * </FormField>
 */
export function FormField({
    label,
    hint,
    error,
    required = false,
    showOptional = false,
    id,
    className,
    children,
}: FormFieldProps) {
    const t = useTranslations();
    const generatedId = useId();
    const controlId = id ?? `field-${generatedId}`;
    const hintId = hint ? `${controlId}-hint` : undefined;
    const errorId = error ? `${controlId}-error` : undefined;
    const describedBy =
        [hintId, errorId].filter(Boolean).join(' ') || undefined;

    return (
        <div className={cn('flex flex-col gap-2', className)}>
            <Label htmlFor={controlId}>
                {label}
                {showOptional && !required && (
                    <span className="ml-1.5 font-normal text-muted-foreground">
                        ({t('site.quote.optional')})
                    </span>
                )}
            </Label>
            {hint && (
                <p id={hintId} className="-mt-1 text-sm text-muted-foreground">
                    {hint}
                </p>
            )}
            {children({
                id: controlId,
                'aria-describedby': describedBy,
                'aria-invalid': error ? true : undefined,
                'aria-required': required ? true : undefined,
            })}
            {error && <FieldError id={errorId}>{error}</FieldError>}
        </div>
    );
}

export function FieldError({
    id,
    children,
}: {
    id?: string;
    children: ReactNode;
}) {
    return (
        <p
            id={id}
            className="flex items-start gap-1.5 text-sm font-semibold text-danger [.tone-charcoal_&]:text-white [.tone-emerald_&]:text-white"
        >
            <span
                aria-hidden
                className="mt-1 size-2 shrink-0 rotate-45 bg-current"
            />
            {children}
        </p>
    );
}

import { useId } from 'react';
import type { ComponentProps, ReactNode } from 'react';
import { cn } from '@/lib/utils';
import { FieldError } from './form-field';

type ChoiceTileGroupProps = {
    legend: ReactNode;
    hint?: ReactNode;
    error?: string;
    columns?: 1 | 2 | 3;
    className?: string;
    children: ReactNode;
};

/** Fieldset of ChoiceTiles. The legend names the group for screen readers. */
export function ChoiceTileGroup({
    legend,
    hint,
    error,
    columns = 2,
    className,
    children,
}: ChoiceTileGroupProps) {
    const id = useId();
    const hintId = hint ? `${id}-hint` : undefined;
    const errorId = error ? `${id}-error` : undefined;

    return (
        <fieldset
            className={cn('flex flex-col gap-3', className)}
            aria-describedby={
                [hintId, errorId].filter(Boolean).join(' ') || undefined
            }
            aria-invalid={error ? true : undefined}
        >
            <legend className="mb-1 text-sm font-semibold text-foreground">
                {legend}
            </legend>
            {hint && (
                <p id={hintId} className="-mt-2 text-sm text-muted-foreground">
                    {hint}
                </p>
            )}
            <div
                className={cn(
                    'grid gap-3',
                    columns === 2 && 'sm:grid-cols-2',
                    columns === 3 && 'sm:grid-cols-2 lg:grid-cols-3',
                )}
            >
                {children}
            </div>
            {error && <FieldError id={errorId}>{error}</FieldError>}
        </fieldset>
    );
}

type ChoiceTileProps = Omit<ComponentProps<'input'>, 'type' | 'children'> & {
    label: ReactNode;
    description?: ReactNode;
    icon?: ReactNode;
    type?: 'radio' | 'checkbox';
};

/**
 * A large, tappable option built on a native radio (or checkbox) input,
 * so keyboard, form submission and SSR all work without JavaScript.
 */
export function ChoiceTile({
    label,
    description,
    icon,
    type = 'radio',
    className,
    ...props
}: ChoiceTileProps) {
    return (
        <label
            className={cn(
                'group/tile relative flex min-h-14 cursor-pointer items-start gap-3 rounded-sm border-2 border-charcoal-200 bg-white p-4 text-charcoal-900 transition-colors hover:border-charcoal-500',
                'has-[:checked]:border-emerald-800 has-[:checked]:bg-emerald-50',
                'has-[:focus-visible]:outline-3 has-[:focus-visible]:outline-offset-2 has-[:focus-visible]:outline-ring',
                'has-[:disabled]:cursor-not-allowed has-[:disabled]:opacity-50',
                className,
            )}
        >
            <input type={type} className="peer sr-only" {...props} />
            <span
                aria-hidden
                className={cn(
                    'mt-0.5 grid size-5 shrink-0 place-items-center border-2 border-charcoal-500 bg-white peer-checked:border-emerald-800',
                    type === 'radio' ? 'rounded-full' : 'rounded-sm',
                    'after:block after:bg-emerald-800 after:opacity-0 peer-checked:after:opacity-100',
                    type === 'radio'
                        ? 'after:size-2.5 after:rounded-full'
                        : 'after:size-2.5',
                )}
            />
            {icon && (
                <span
                    aria-hidden
                    className="shrink-0 text-emerald-800 [&_svg]:size-6"
                >
                    {icon}
                </span>
            )}
            <span className="flex flex-col gap-1">
                <span className="leading-snug font-semibold">{label}</span>
                {description && (
                    <span className="text-sm text-charcoal-600">
                        {description}
                    </span>
                )}
            </span>
        </label>
    );
}

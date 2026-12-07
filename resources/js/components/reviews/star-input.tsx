import { Star } from "lucide-react";
import { useId, useState } from "react";
import { FieldError } from "@/components/site/form-field";
import { useTranslations } from "@/lib/i18n";
import { cn } from "@/lib/utils";

/**
 * 1–5 star rating as a native radio group: arrow keys move between stars,
 * each star is announced as "4 stars, Good", and the chosen label is shown
 * as text so the rating never relies on colour alone.
 */
export function StarInput({
    legend,
    value,
    onChange,
    error,
}: {
    legend: string;
    value: number | null;
    onChange: (value: number) => void;
    error?: string;
}) {
    const t = useTranslations();
    const id = useId();
    const [hovered, setHovered] = useState<number | null>(null);
    const shown = hovered ?? value ?? 0;
    const errorId = error ? `${id}-error` : undefined;
    const label = (stars: number) =>
        t(`site.reviews.form.rating_labels.${stars}`);

    return (
        <fieldset
            aria-describedby={errorId}
            aria-invalid={error ? true : undefined}
            className="flex flex-col gap-2"
        >
            <legend className="mb-1 text-sm font-semibold text-foreground">
                {legend}
            </legend>
            <div className="flex flex-wrap items-center gap-x-4 gap-y-2">
                <div className="flex" onMouseLeave={() => setHovered(null)}>
                    {[1, 2, 3, 4, 5].map((stars) => (
                        <label
                            key={stars}
                            className="group relative cursor-pointer p-1"
                            onMouseEnter={() => setHovered(stars)}
                        >
                            <input
                                type="radio"
                                name={`${id}-rating`}
                                value={stars}
                                checked={value === stars}
                                onChange={() => onChange(stars)}
                                className="peer sr-only"
                            />
                            <span className="sr-only">
                                {t("site.reviews.form.rating_option", {
                                    count: stars,
                                })}
                                , {label(stars)}
                            </span>
                            <Star
                                aria-hidden
                                strokeWidth={1.5}
                                className={cn(
                                    "size-10 rounded-sm transition-colors motion-reduce:transition-none peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-ring sm:size-11",
                                    stars <= shown
                                        ? "fill-gold-500 text-gold-700"
                                        : "fill-transparent text-charcoal-400",
                                )}
                            />
                        </label>
                    ))}
                </div>
                <p aria-hidden className="min-w-24 font-semibold text-heading">
                    {shown > 0 ? label(shown) : ""}
                </p>
            </div>
            {error && <FieldError id={errorId}>{error}</FieldError>}
        </fieldset>
    );
}

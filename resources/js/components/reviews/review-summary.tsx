import { BadgeCheck } from "lucide-react";
import { StarRating } from "@/components/site/star-rating";
import type { ReviewWallData } from "@/generated/types";
import { useTranslations } from "@/lib/i18n";

/**
 * Average rating over every published review (whatever the filters), with a
 * plain-text breakdown per star level so the bars are never the only cue.
 */
export function ReviewSummary({ wall }: { wall: ReviewWallData }) {
    const t = useTranslations();
    const largest = Math.max(1, ...wall.distribution.map((row) => row.count));

    return (
        <div className="grid gap-8 rounded-sm border bg-white p-6 sm:grid-cols-[auto_1fr] sm:items-center sm:gap-12 lg:p-8">
            {wall.average !== null && (
                <div className="flex flex-col gap-2">
                    <p className="text-sm font-semibold tracking-[0.08em] text-muted-foreground uppercase">
                        {t("site.reviews.average")}
                    </p>
                    <p className="flex items-baseline gap-2">
                        <span className="font-heading text-display leading-none font-bold text-heading tabular-nums">
                            {wall.average.toFixed(1)}
                        </span>
                        <span className="text-muted-foreground">
                            {t("site.reviews.out_of")}
                        </span>
                    </p>
                    <StarRating value={wall.average} />
                    <p className="text-sm text-muted-foreground">
                        {wall.basedOnLabel}
                    </p>
                    {wall.verifiedLabel && (
                        <p className="flex items-center gap-1.5 text-sm text-emerald-800">
                            <BadgeCheck aria-hidden className="size-4" />
                            {wall.verifiedLabel}
                        </p>
                    )}
                </div>
            )}
            <div>
                <h2 className="sr-only">{t("site.reviews.distribution")}</h2>
                <ul className="flex flex-col gap-2">
                    {wall.distribution.map((row) => (
                        <li
                            key={row.stars}
                            className="grid grid-cols-[4.5rem_1fr_2.5rem] items-center gap-3 text-sm"
                        >
                            <span className="sr-only">
                                {t("site.reviews.distribution_row", {
                                    stars: row.stars,
                                    count: row.count,
                                })}
                            </span>
                            <span aria-hidden className="tabular-nums">
                                {row.stars} ★
                            </span>
                            <span
                                aria-hidden
                                className="h-2.5 overflow-hidden rounded-full bg-charcoal-100"
                            >
                                <span
                                    className="block h-full rounded-full bg-gold-600"
                                    style={{
                                        width: `${(row.count / largest) * 100}%`,
                                    }}
                                />
                            </span>
                            <span
                                aria-hidden
                                className="text-right text-muted-foreground tabular-nums"
                            >
                                {row.count}
                            </span>
                        </li>
                    ))}
                </ul>
            </div>
        </div>
    );
}

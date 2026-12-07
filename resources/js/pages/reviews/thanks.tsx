import { Link } from "@inertiajs/react";
import { CheckCircle2 } from "lucide-react";
import { Eyebrow } from "@/components/site/eyebrow";
import { Heading } from "@/components/site/heading";
import { PageMeta } from "@/components/site/page-meta";
import { Section } from "@/components/site/section";
import { Button } from "@/components/ui/button";
import type { SeoData } from "@/generated/types";
import { useTranslations } from "@/lib/i18n";
import { home } from "@/routes";

/** Shown once after a review is sent (noindex). */
export default function ReviewThanks({
    seo,
    message,
    reviewsHref,
}: {
    seo: SeoData;
    message: string;
    reviewsHref: string | null;
}) {
    const t = useTranslations();

    return (
        <>
            <PageMeta seo={seo} />
            <Section tone="paper" blueprint aria-labelledby="thanks-heading">
                <div className="flex max-w-2xl flex-col gap-5">
                    <CheckCircle2
                        aria-hidden
                        className="size-12 text-success"
                    />
                    <Eyebrow>{t("site.reviews.thanks.title")}</Eyebrow>
                    <Heading as="h1" id="thanks-heading">
                        {t("site.reviews.thanks.heading")}
                    </Heading>
                    <p className="text-lead">{message}</p>
                    <div className="flex flex-wrap gap-3">
                        {reviewsHref && (
                            <Button asChild>
                                <Link href={reviewsHref}>
                                    {t("site.reviews.thanks.read")}
                                </Link>
                            </Button>
                        )}
                        <Button asChild variant="secondary">
                            <Link href={home()}>
                                {t("site.reviews.thanks.home")}
                            </Link>
                        </Button>
                    </div>
                </div>
            </Section>
        </>
    );
}

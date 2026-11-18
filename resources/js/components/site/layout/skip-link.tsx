import { useTranslations } from '@/lib/i18n';

/** First focusable element on every page; jumps past the header to <main>. */
export function SkipLink() {
    const t = useTranslations();

    return (
        <a
            href="#main"
            className="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[60] focus:rounded-sm focus:bg-white focus:px-5 focus:py-3 focus:font-semibold focus:text-emerald-800 focus:shadow-lg"
        >
            {t('site.skip_to_content')}
        </a>
    );
}

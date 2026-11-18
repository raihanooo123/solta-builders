import { usePage } from '@inertiajs/react';

export type Replacements = Record<string, string | number>;

/**
 * Interface wording from lang/en_GB (shared once as dot-keyed strings).
 * Placeholders use Laravel's `:name` syntax.
 */
export function useTranslations() {
    const translations = usePage().props.translations;

    return (key: string, replacements: Replacements = {}): string => {
        let value = translations[key] ?? key;

        // Longest names first so `:name` doesn't clobber `:name_full`.
        for (const name of Object.keys(replacements).sort(
            (a, b) => b.length - a.length,
        )) {
            value = value.replaceAll(`:${name}`, String(replacements[name]));
        }

        return value;
    };
}

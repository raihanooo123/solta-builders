import { Head } from '@inertiajs/react';
import type { SeoData } from '@/generated/types';

/**
 * Title, description, canonical and robots for a page. The same tags are in
 * the server's fallback head, keyed so Inertia replaces rather than duplicates them.
 */
export function PageMeta({ seo }: { seo: SeoData }) {
    return (
        <Head title={seo.title}>
            {seo.description && (
                <meta
                    head-key="description"
                    name="description"
                    content={seo.description}
                />
            )}
            <link head-key="canonical" rel="canonical" href={seo.canonical} />
            {seo.noindex && (
                <meta head-key="robots" name="robots" content="noindex" />
            )}
        </Head>
    );
}

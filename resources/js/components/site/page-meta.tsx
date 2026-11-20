import { Head, usePage } from '@inertiajs/react';
import type { SeoData } from '@/generated/types';

/**
 * Title, description, canonical, robots and the social sharing tags (Open
 * Graph, Twitter card) for a page. The same tags are in the server's fallback
 * head, keyed so Inertia replaces rather than duplicates them. Sharing tags
 * fall back to the title, description and the site's share image.
 */
export function PageMeta({ seo }: { seo: SeoData }) {
    const { site } = usePage().props;
    const image = seo.image ?? site.image;
    const ogDescription = seo.ogDescription ?? seo.description;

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
            <meta head-key="og:type" property="og:type" content={seo.type} />
            <meta
                head-key="og:site_name"
                property="og:site_name"
                content={site.siteName}
            />
            <meta
                head-key="og:locale"
                property="og:locale"
                content={site.locale}
            />
            <meta head-key="og:url" property="og:url" content={seo.canonical} />
            <meta
                head-key="og:title"
                property="og:title"
                content={seo.ogTitle ?? seo.title}
            />
            {ogDescription && (
                <meta
                    head-key="og:description"
                    property="og:description"
                    content={ogDescription}
                />
            )}
            {image && (
                <meta
                    head-key="og:image"
                    property="og:image"
                    content={image.url}
                />
            )}
            {image && (
                <meta
                    head-key="og:image:width"
                    property="og:image:width"
                    content={String(image.width)}
                />
            )}
            {image && (
                <meta
                    head-key="og:image:height"
                    property="og:image:height"
                    content={String(image.height)}
                />
            )}
            {image && (
                <meta
                    head-key="og:image:alt"
                    property="og:image:alt"
                    content={image.alt}
                />
            )}
            <meta
                head-key="twitter:card"
                name="twitter:card"
                content={image ? 'summary_large_image' : 'summary'}
            />
        </Head>
    );
}

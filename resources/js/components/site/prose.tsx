import type { ComponentProps } from 'react';
import { cn } from '@/lib/utils';

/**
 * Typography for rich text from the database (service bodies, legal pages).
 * Pass sanitised HTML via `html`, or children.
 */
export function Prose({
    html,
    className,
    children,
    ...props
}: ComponentProps<'div'> & { html?: string }) {
    const classes = cn(
        'max-w-[68ch] text-base leading-relaxed text-foreground',
        '[&_h2]:mt-12 [&_h2]:font-heading [&_h2]:text-h3 [&_h2]:font-bold [&_h2]:text-heading [&_h3]:mt-8 [&_h3]:font-heading [&_h3]:text-h4 [&_h3]:font-semibold [&_h3]:text-heading [&>*+*]:mt-5',
        '[&_a]:text-link [&_a]:underline [&_a]:underline-offset-4 [&_a:hover]:decoration-2',
        '[&_li+li]:mt-2 [&_ul]:list-none [&_ul]:pl-0 [&_ul>li]:relative [&_ul>li]:pl-6 [&_ul>li]:before:absolute [&_ul>li]:before:top-[0.7em] [&_ul>li]:before:left-0 [&_ul>li]:before:size-2 [&_ul>li]:before:rotate-45 [&_ul>li]:before:bg-rule',
        '[&_ol]:list-decimal [&_ol]:pl-6 [&_ol>li]:marker:font-semibold [&_ol>li]:marker:text-accent-text',
        '[&_strong]:font-semibold [&_strong]:text-heading',
        '[&_blockquote]:border-l-4 [&_blockquote]:border-rule [&_blockquote]:pl-5 [&_blockquote]:text-lead [&_blockquote]:text-muted-foreground',
        '[&_hr]:my-10 [&_hr]:border-rule/50',
        '[&_table]:w-full [&_table]:text-sm [&_td]:border-b [&_td]:py-2 [&_th]:border-b-2 [&_th]:py-2 [&_th]:text-left',
        className,
    );

    if (html !== undefined) {
        return (
            <div
                className={classes}
                dangerouslySetInnerHTML={{ __html: html }}
                {...props}
            />
        );
    }

    return (
        <div className={classes} {...props}>
            {children}
        </div>
    );
}

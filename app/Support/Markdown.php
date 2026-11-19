<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Editor-written Markdown to HTML for public pages. Raw HTML in the source is
 * stripped and unsafe links (javascript:, data:, …) are not rendered as links.
 * A "#" heading becomes an H2, since the page already has its own H1.
 */
final class Markdown
{
    public static function toHtml(?string $markdown): ?string
    {
        if (blank($markdown)) {
            return null;
        }

        $html = Str::markdown($markdown, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
            'max_nesting_level' => 20,
        ]);

        $html = (string) preg_replace('#<(/?)h1(\s|>)#i', '<$1h2$2', $html);

        return trim($html) === '' ? null : trim($html);
    }
}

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

    /**
     * As toHtml(), with an `id` on every H2 for a table of contents.
     *
     * @return array{html: string|null, headings: list<array{id: string, text: string}>}
     */
    public static function withHeadingIds(?string $markdown): array
    {
        $html = self::toHtml($markdown);
        $headings = [];

        if ($html === null) {
            return ['html' => null, 'headings' => []];
        }

        $html = (string) preg_replace_callback('#<h2>(.*?)</h2>#is', function (array $match) use (&$headings): string {
            $text = trim(html_entity_decode(strip_tags($match[1]), ENT_QUOTES | ENT_HTML5));
            $base = Str::slug($text) ?: 'section';
            $id = $base;
            $suffix = 2;

            while (in_array($id, array_column($headings, 'id'), true)) {
                $id = "{$base}-{$suffix}";
                $suffix++;
            }

            $headings[] = ['id' => $id, 'text' => $text];

            return '<h2 id="'.e($id).'">'.$match[1].'</h2>';
        }, $html);

        return ['html' => $html, 'headings' => $headings];
    }
}

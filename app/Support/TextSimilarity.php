<?php

namespace App\Support;

/**
 * Plain-text measures for editor-written Markdown: word counts and a simple
 * near-duplicate score (Jaccard similarity of word 3-gram shingles).
 */
final class TextSimilarity
{
    /**
     * Words in the rendered text (Markdown syntax and links' URLs ignored).
     */
    public static function wordCount(?string $markdown): int
    {
        return count(self::words($markdown));
    }

    /**
     * Similarity from 0 (nothing shared) to 1 (identical), comparing sets of
     * consecutive word triples. Names in $ignore (e.g. area names) are treated
     * as the same placeholder, so swapping one town name for another doesn't
     * make a copied page look different.
     *
     * @param  list<string>  $ignore
     */
    public static function similarity(?string $a, ?string $b, array $ignore = [], int $size = 3): float
    {
        $shinglesA = self::shingles(self::words($a, $ignore), $size);
        $shinglesB = self::shingles(self::words($b, $ignore), $size);

        if ($shinglesA === [] || $shinglesB === []) {
            return 0.0;
        }

        $intersection = count(array_intersect_key($shinglesA, $shinglesB));
        $union = count($shinglesA + $shinglesB);

        return $intersection / $union;
    }

    /**
     * @param  list<string>  $ignore
     * @return list<string>
     */
    private static function words(?string $markdown, array $ignore = []): array
    {
        if (blank($markdown)) {
            return [];
        }

        $text = mb_strtolower(html_entity_decode(strip_tags((string) Markdown::toHtml($markdown)), ENT_QUOTES | ENT_HTML5));
        $text = str_replace(['’', '‘'], "'", $text);

        // Longest names first, so "St Albans" is replaced before "Albans".
        usort($ignore, fn (string $x, string $y): int => mb_strlen($y) <=> mb_strlen($x));
        foreach ($ignore as $name) {
            if (filled($name)) {
                $text = (string) preg_replace('/\b'.preg_quote(mb_strtolower($name), '/').'\b/u', ' placename ', $text);
            }
        }

        return array_values(array_filter(preg_split("/[^\\p{L}\\p{N}']+/u", $text) ?: [], fn (string $word): bool => $word !== '' && $word !== "'"));
    }

    /**
     * @param  list<string>  $words
     * @return array<string, true>
     */
    private static function shingles(array $words, int $size): array
    {
        $shingles = [];

        for ($i = 0, $n = count($words) - $size; $i <= $n; $i++) {
            $shingles[implode(' ', array_slice($words, $i, $size))] = true;
        }

        return $shingles;
    }
}

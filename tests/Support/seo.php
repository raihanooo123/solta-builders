<?php

/**
 * The <loc> values of a sitemap.
 *
 * @return list<string>
 */
function sitemapLocations(string $xml): array
{
    $document = simplexml_load_string($xml);
    expect($document)->not->toBeFalse('The sitemap is not valid XML.');

    $document->registerXPathNamespace('s', 'http://www.sitemaps.org/schemas/sitemap/0.9');

    return array_map(fn (SimpleXMLElement $loc): string => (string) $loc, $document->xpath('//s:url/s:loc') ?: []);
}

<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Support\PublicCache;
use App\Support\Seo\SitemapBuilder;
use Illuminate\Http\Response;
use Spatie\Sitemap\Sitemap;
use Spatie\Sitemap\Tags\Url;

/**
 * robots.txt and sitemap.xml, generated so they follow the environment and
 * the content. (No public/robots.txt: the web server would serve it instead.)
 */
class SeoFilesController extends Controller
{
    /** Paths crawlers should skip in production. */
    public const array DISALLOWED = ['/admin', '/livewire', '/quote/thanks', '/_design'];

    public function robots(): Response
    {
        if (! app()->isProduction()) {
            $body = "# Not the live site: nothing here should be indexed.\nUser-agent: *\nDisallow: /\n";
        } else {
            $lines = ['User-agent: *', ...array_map(fn (string $path): string => "Disallow: {$path}", self::DISALLOWED)];
            $lines[] = '';
            $lines[] = 'Sitemap: '.rtrim((string) config('app.url'), '/').route('sitemap', absolute: false);
            $body = implode("\n", $lines)."\n";
        }

        return response($body, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function sitemap(SitemapBuilder $builder): Response
    {
        $xml = PublicCache::remember('sitemap.xml', function () use ($builder): string {
            $sitemap = Sitemap::create();

            foreach ($builder->entries() as $entry) {
                $url = Url::create($entry['url']);

                if ($entry['lastmod'] !== null) {
                    $url->setLastModificationDate($entry['lastmod']);
                }

                $sitemap->add($url);
            }

            return $sitemap->render();
        });

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}

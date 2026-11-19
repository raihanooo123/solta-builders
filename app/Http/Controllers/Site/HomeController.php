<?php

namespace App\Http\Controllers\Site;

use App\Actions\Site\BuildPageSections;
use App\Data\Home\HeroSectionData;
use App\Data\Home\SeoData;
use App\Http\Controllers\Controller;
use App\Settings\CompanySettings;
use App\Settings\SiteSettings;
use App\Support\PublicCache;
use App\Support\Seo\StructuredData;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __invoke(BuildPageSections $buildHomePage, StructuredData $structuredData, SiteSettings $site, CompanySettings $company): Response
    {
        /** @var array{sections: list<array<string, mixed>>, jsonLd: array<string, mixed>, preload: list<array{srcset: string, sizes: string, media: string|null}>} $page */
        $page = PublicCache::remember('home.page', function () use ($buildHomePage, $structuredData): array {
            $sections = $buildHomePage();
            $hero = collect($sections)->first(fn ($section): bool => $section instanceof HeroSectionData);
            $background = $hero instanceof HeroSectionData ? $hero->background : null;

            return [
                'sections' => array_map(fn ($section): array => $section->toArray(), $sections),
                'jsonLd' => $structuredData->forHome($sections),
                'preload' => $background ? [['srcset' => $background->srcset, 'sizes' => '100vw', 'media' => null]] : [],
            ];
        });

        $seo = new SeoData(
            title: $site->home_title ?: $company->trading_name,
            description: $site->home_description ?: null,
            canonical: rtrim((string) config('app.url'), '/').'/',
        );

        return Inertia::render('home', [
            'sections' => $page['sections'],
            'seo' => $seo->toArray(),
        ])->withViewData([
            'seo' => $seo,
            'jsonLd' => $page['jsonLd'],
            'preloadImages' => $page['preload'],
        ]);
    }
}

<?php

namespace App\Http\Controllers\Site;

use App\Actions\Site\BuildTeamSection;
use App\Data\BreadcrumbData;
use App\Data\ContentPageData;
use App\Data\Home\ImageData;
use App\Data\Home\SeoData;
use App\Data\Home\TeamSectionData;
use App\Data\TocItemData;
use App\Enums\PageSectionType;
use App\Enums\PageType;
use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Models\PageSection;
use App\Settings\CompanySettings;
use App\Support\Markdown;
use App\Support\PublicCache;
use App\Support\Seo\StructuredData;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Legal and content pages at the root (/privacy-notice, /about-us). The
 * wording comes from the admin; this is the template only.
 */
class PageController extends Controller
{
    /** Page key of the team section shown on content pages with show_team on. */
    public const string TEAM_TEMPLATE = 'content-template';

    /** A table of contents is shown from this many sections. */
    public const int CONTENTS_FROM = 3;

    /** The hero image spans the text column (max 68ch, about 720px). */
    public const string IMAGE_SIZES = '(min-width: 1024px) 720px, calc(100vw - 48px)';

    public const string IMAGE_PHONE_SIZES = 'calc(100vw - 32px)';

    public function __invoke(Page $page, StructuredData $structuredData, CompanySettings $company, BuildTeamSection $buildTeam): Response
    {
        abort_unless($page->is_published, 404);

        /** @var array{page: array<string, mixed>, jsonLd: array<string, mixed>, seo: array{title: string, description: string|null, canonical: string, noindex: bool, ogTitle: string|null, ogDescription: string|null, image: array<string, mixed>|null}, preload: list<array{srcset: string, sizes: string, media: string|null}>} $cached */
        $cached = PublicCache::remember("pages.show.{$page->id}", function () use ($page, $structuredData, $company, $buildTeam): array {
            $meta = $page->seoMeta;
            $body = Markdown::withHeadingIds($page->body);
            $isLegal = $page->type === PageType::Legal;
            $url = rtrim((string) config('app.url'), '/').'/'.$page->slug;
            $canonical = $meta?->canonical_url ?: $url;
            $breadcrumbs = [
                new BreadcrumbData(__('site.breadcrumbs.home'), route('home', absolute: false)),
                new BreadcrumbData($page->title, null),
            ];
            $description = $meta?->meta_description
                ?: ($page->summary ?: ($body['html'] ? Str::limit(trim(strip_tags($body['html'])), 155) : null));
            $reviewed = $isLegal ? $page->last_reviewed_on : null;
            $hero = $isLegal ? null : $page->heroImage();

            $data = new ContentPageData(
                title: $page->title,
                summary: $page->summary,
                bodyHtml: $body['html'],
                isLegal: $isLegal,
                lastReviewed: $reviewed?->translatedFormat('j F Y'),
                lastReviewedIso: $reviewed?->toDateString(),
                breadcrumbs: $breadcrumbs,
                contents: count($body['headings']) >= self::CONTENTS_FROM
                    ? array_map(fn (array $heading): TocItemData => new TocItemData($heading['id'], $heading['text']), $body['headings'])
                    : [],
                team: ! $isLegal && $page->show_team ? $this->team($buildTeam) : null,
                image: $hero ? ImageData::fromWidths($hero, Page::HERO_WIDTHS, (string) $hero->getCustomProperty('alt'))?->withSlots(self::IMAGE_SIZES, self::IMAGE_PHONE_SIZES) : null,
            );

            return [
                'page' => $data->toArray(),
                'jsonLd' => $structuredData->forContentPage($page, $canonical, $description, $breadcrumbs),
                'seo' => [
                    'title' => $meta?->meta_title ?: __('site.meta.title', ['page' => $page->title, 'company' => $company->trading_name]),
                    'description' => $description,
                    'canonical' => $canonical,
                    'noindex' => (bool) $meta?->noindex,
                    'ogTitle' => $meta?->og_title ?: null,
                    'ogDescription' => $meta?->og_description ?: null,
                    'image' => $isLegal ? null : $page->heroShareImage()?->toArray(),
                ],
                'preload' => $data->image?->preloads() ?? [],
            ];
        });

        $seo = SeoData::from($cached['seo']);

        return Inertia::render('pages/show', ['page' => $cached['page'], 'seo' => $seo->toArray()])
            ->withViewData(['seo' => $seo, 'jsonLd' => $cached['jsonLd'], 'preloadImages' => $cached['preload']]);
    }

    /** The "content-template" team section, if it is switched on. */
    private function team(BuildTeamSection $buildTeam): ?TeamSectionData
    {
        $section = PageSection::query()->forPage(self::TEAM_TEMPLATE)->where('type', PageSectionType::Team)->first();

        return $section === null ? null : $buildTeam($section);
    }
}

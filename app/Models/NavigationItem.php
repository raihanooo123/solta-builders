<?php

namespace App\Models;

use App\Enums\NavigationLinkType;
use App\Enums\NavigationLocation;
use App\Models\Concerns\FlushesPublicCache;
use App\Models\Concerns\RecordsAdminActivity;
use App\Support\Guides\Guides;
use App\Support\Protection\Protection;
use App\Support\Reviews\ReviewsPage;
use Database\Factories\NavigationItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property NavigationLocation $location
 * @property int|null $parent_id
 * @property string|null $label
 * @property NavigationLinkType|null $link_type
 * @property string|null $route_name
 * @property string|null $url
 * @property bool $shows_services_menu
 * @property int $sort_order
 * @property bool $is_active
 * @property-read Model|null $linkable
 *
 * A header or footer menu entry. Top-level footer items are column headings;
 * children group under their parent. Links to unpublished or hidden records
 * resolve to no URL, and the item is left out of the menu.
 */
#[Fillable(['location', 'parent_id', 'label', 'link_type', 'linkable_type', 'linkable_id', 'route_name', 'url', 'shows_services_menu', 'sort_order', 'is_active'])]
class NavigationItem extends Model
{
    /** @use HasFactory<NavigationItemFactory> */
    use FlushesPublicCache, HasFactory, RecordsAdminActivity;

    /**
     * Named routes an editor may link to: public pages that take no parameters.
     */
    public const array LINKABLE_ROUTES = [
        'home',
        'services.index',
        'areas.index',
        'projects.index',
        'reviews.index',
        'protection.index',
        'guides.index',
        'quote.create',
        'contact',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'location' => NavigationLocation::class,
            'link_type' => NavigationLinkType::class,
            'shows_services_menu' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<self, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * @return HasMany<self, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function linkable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * Active top-level items for a location, in order.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function menu(Builder $query, NavigationLocation $location): void
    {
        $query->active()
            ->where('location', $location)
            ->whereNull('parent_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /**
     * Site-relative URL, or null when the target is missing, unpublished or hidden.
     */
    public function href(): ?string
    {
        $target = $this->linkable;

        return match ($this->link_type) {
            null => null,
            NavigationLinkType::Service => $target instanceof Service && $target->is_published
                ? route('services.show', $target->slug, absolute: false) : null,
            NavigationLinkType::Area => $target instanceof Area && $target->show_page
                ? route('areas.show', $target->slug, absolute: false) : null,
            NavigationLinkType::Page => $target instanceof Page && $target->is_published
                ? route('pages.show', $target->slug, absolute: false) : null,
            NavigationLinkType::Route => $this->route_name !== null
                && in_array($this->route_name, self::LINKABLE_ROUTES, true)
                && Route::has($this->route_name)
                // /reviews only exists once a review is published.
                && ($this->route_name !== 'reviews.index' || ReviewsPage::available())
                // /your-protection only exists while there is something to show.
                && ($this->route_name !== 'protection.index' || Protection::available())
                // /guides only exists once a guide is published.
                && ($this->route_name !== 'guides.index' || Guides::available())
                ? route($this->route_name, absolute: false) : null,
            NavigationLinkType::Url => $this->safeUrl(),
        };
    }

    /**
     * The item's own label, or the linked record's name.
     */
    public function displayLabel(): ?string
    {
        if (filled($this->label)) {
            return $this->label;
        }

        $target = $this->linkable;

        return match (true) {
            $target instanceof Service => $target->menu_label ?: $target->name,
            $target instanceof Area => $target->name,
            $target instanceof Page => $target->title,
            default => null,
        };
    }

    /**
     * Whether the URL leaves the site.
     */
    public function isExternal(): bool
    {
        $href = $this->href();

        if ($href === null || ! Str::startsWith($href, ['http://', 'https://'])) {
            return false;
        }

        return parse_url($href, PHP_URL_HOST) !== parse_url((string) config('app.url'), PHP_URL_HOST);
    }

    /**
     * Only web, mail and phone links, or site-relative paths, are allowed.
     */
    private function safeUrl(): ?string
    {
        $url = trim((string) $this->url);

        if ($url === '') {
            return null;
        }

        if (Str::startsWith($url, '/') && ! Str::startsWith($url, '//')) {
            return $url;
        }

        return Str::startsWith(Str::lower($url), ['https://', 'http://', 'mailto:', 'tel:']) ? $url : null;
    }
}

<?php

namespace App\Actions\Site;

use App\Data\HeaderNavigationItemData;
use App\Data\NavigationData;
use App\Data\NavigationGroupData;
use App\Data\NavigationLinkData;
use App\Enums\NavigationLocation;
use App\Models\NavigationItem;
use App\Models\Service;
use App\Models\ServiceCategory;
use Illuminate\Database\Eloquent\Collection;

/**
 * Builds the header and footer menus from navigation items. Items whose target
 * is unpublished or hidden are dropped, as are parents left with nothing to show.
 */
class BuildNavigation
{
    /** @var array<int, NavigationGroupData>|null */
    private ?array $serviceGroups = null;

    public function __invoke(): NavigationData
    {
        return new NavigationData(
            header: $this->header(),
            footer: $this->footer(),
        );
    }

    /**
     * @return array<int, HeaderNavigationItemData>
     */
    private function header(): array
    {
        $items = [];

        foreach ($this->itemsFor(NavigationLocation::Header) as $item) {
            $label = $item->displayLabel();
            $href = $item->href();
            $serviceGroups = $item->shows_services_menu ? $this->serviceGroups() : [];
            $links = $this->links($item->children);

            if ($label === null || ($href === null && $links === [] && $serviceGroups === [])) {
                continue;
            }

            $items[] = new HeaderNavigationItemData(
                label: $label,
                href: $href,
                isExternal: $item->isExternal(),
                links: $links,
                serviceGroups: $serviceGroups,
            );
        }

        return $items;
    }

    /**
     * @return array<int, NavigationGroupData>
     */
    private function footer(): array
    {
        $groups = [];

        foreach ($this->itemsFor(NavigationLocation::Footer) as $item) {
            $label = $item->displayLabel();
            $links = $item->shows_services_menu
                ? $this->allServiceLinks()
                : $this->links($item->children);

            if ($label === null || $links === []) {
                continue;
            }

            $groups[] = new NavigationGroupData(label: $label, href: $item->href(), links: $links);
        }

        return $groups;
    }

    /**
     * @return Collection<int, NavigationItem>
     */
    private function itemsFor(NavigationLocation $location): Collection
    {
        return NavigationItem::query()
            ->menu($location)
            ->with(['linkable', 'children' => fn ($query) => $query->active()->with('linkable')])
            ->get();
    }

    /**
     * @param  iterable<NavigationItem>  $items
     * @return array<int, NavigationLinkData>
     */
    private function links(iterable $items): array
    {
        $links = [];

        foreach ($items as $item) {
            $label = $item->displayLabel();
            $href = $item->href();

            if ($label !== null && $href !== null) {
                $links[] = new NavigationLinkData($label, $href, $item->isExternal());
            }
        }

        return $links;
    }

    /**
     * Every menu service as one flat list (footer column).
     *
     * @return array<int, NavigationLinkData>
     */
    private function allServiceLinks(): array
    {
        $links = [];

        foreach ($this->serviceGroups() as $group) {
            array_push($links, ...$group->links);
        }

        return $links;
    }

    /**
     * Published menu services grouped by published category, both in sort order.
     *
     * @return array<int, NavigationGroupData>
     */
    private function serviceGroups(): array
    {
        return $this->serviceGroups ??= ServiceCategory::query()
            ->published()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->with(['services' => fn ($query) => $query->inMenu()->orderBy('sort_order')->orderBy('name')])
            ->get()
            ->map(fn (ServiceCategory $category): NavigationGroupData => new NavigationGroupData(
                label: $category->name,
                href: null,
                links: $category->services
                    ->map(fn (Service $service): NavigationLinkData => new NavigationLinkData(
                        $service->menu_label ?: $service->name,
                        route('services.show', $service->slug, absolute: false),
                    ))
                    ->values()
                    ->all(),
            ))
            ->filter(fn (NavigationGroupData $group): bool => $group->links !== [])
            ->values()
            ->all();
    }
}

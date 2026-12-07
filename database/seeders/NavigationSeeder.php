<?php

namespace Database\Seeders;

use App\Enums\NavigationLinkType;
use App\Enums\NavigationLocation;
use App\Models\NavigationItem;
use App\Models\Page;
use Illuminate\Database\Seeder;

/**
 * Seeds the starting header and footer menus. A location that already has items
 * is left alone, so edits made in the admin are never overwritten.
 */
class NavigationSeeder extends Seeder
{
    public function run(): void
    {
        if (! $this->hasItems(NavigationLocation::Header)) {
            $this->seedHeader();
        }

        if (! $this->hasItems(NavigationLocation::Footer)) {
            $this->seedFooter();
        }
    }

    private function seedHeader(): void
    {
        $this->route(NavigationLocation::Header, 'Services', 'services.index', 0, servicesMenu: true);
        $this->route(NavigationLocation::Header, 'Areas We Cover', 'areas.index', 1);
        $this->route(NavigationLocation::Header, 'Projects', 'projects.index', 2);
        $this->route(NavigationLocation::Header, 'Guides', 'guides.index', 3);
        $this->page(NavigationLocation::Header, 'about-us', 4, label: 'About');
        $this->route(NavigationLocation::Header, 'Contact', 'contact', 5);
    }

    private function seedFooter(): void
    {
        $this->heading('Services', 0, servicesMenu: true);

        $company = $this->heading('Company', 1);
        $this->page(NavigationLocation::Footer, 'about-us', 0, parent: $company);
        $this->route(NavigationLocation::Footer, 'Projects', 'projects.index', 1, parent: $company);
        $this->route(NavigationLocation::Footer, 'Reviews', 'reviews.index', 2, parent: $company);
        $this->route(NavigationLocation::Footer, 'Your Protection', 'protection.index', 3, parent: $company);
        $this->route(NavigationLocation::Footer, 'Guides', 'guides.index', 4, parent: $company);
        $this->route(NavigationLocation::Footer, 'Areas We Cover', 'areas.index', 5, parent: $company);
        $this->route(NavigationLocation::Footer, 'Contact', 'contact', 6, parent: $company);
        $this->route(NavigationLocation::Footer, 'Get a Free Quote', 'quote.create', 7, parent: $company);

        $legal = $this->heading('Legal', 2);
        foreach (['privacy-notice', 'cookie-policy', 'terms-and-conditions', 'complaints-procedure', 'accessibility-statement'] as $order => $slug) {
            $this->page(NavigationLocation::Footer, $slug, $order, parent: $legal);
        }
    }

    private function hasItems(NavigationLocation $location): bool
    {
        return NavigationItem::query()->where('location', $location)->exists();
    }

    private function heading(string $label, int $order, bool $servicesMenu = false): NavigationItem
    {
        return NavigationItem::query()->create([
            'location' => NavigationLocation::Footer,
            'label' => $label,
            'link_type' => null,
            'shows_services_menu' => $servicesMenu,
            'sort_order' => $order,
        ]);
    }

    private function route(
        NavigationLocation $location,
        string $label,
        string $routeName,
        int $order,
        ?NavigationItem $parent = null,
        bool $servicesMenu = false,
    ): void {
        NavigationItem::query()->create([
            'location' => $location,
            'parent_id' => $parent?->id,
            'label' => $label,
            'link_type' => NavigationLinkType::Route,
            'route_name' => $routeName,
            'shows_services_menu' => $servicesMenu,
            'sort_order' => $order,
        ]);
    }

    private function page(
        NavigationLocation $location,
        string $slug,
        int $order,
        ?NavigationItem $parent = null,
        ?string $label = null,
    ): void {
        $page = Page::query()->where('slug', $slug)->first();

        if ($page === null) {
            return;
        }

        NavigationItem::query()->create([
            'location' => $location,
            'parent_id' => $parent?->id,
            'label' => $label,
            'link_type' => NavigationLinkType::Page,
            'linkable_type' => $page->getMorphClass(),
            'linkable_id' => $page->id,
            'sort_order' => $order,
        ]);
    }
}

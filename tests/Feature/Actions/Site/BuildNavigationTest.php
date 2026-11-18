<?php

use App\Actions\Site\BuildNavigation;
use App\Data\NavigationData;
use App\Enums\NavigationLinkType;
use App\Models\Area;
use App\Models\NavigationItem;
use App\Models\Page;
use App\Models\Service;
use App\Models\ServiceCategory;

function buildNavigation(): NavigationData
{
    return app(BuildNavigation::class)();
}

test('header items link to their targets in order and inactive items are skipped', function () {
    NavigationItem::factory()->create(['label' => 'Contact', 'route_name' => 'contact', 'sort_order' => 2]);
    NavigationItem::factory()->create(['label' => 'Projects', 'route_name' => 'projects.index', 'sort_order' => 1]);
    NavigationItem::factory()->create(['label' => 'Hidden', 'is_active' => false]);

    $header = buildNavigation()->header;

    expect(array_map(fn ($item) => [$item->label, $item->href], $header))->toBe([
        ['Projects', '/projects'],
        ['Contact', '/contact'],
    ]);
});

test('links to unpublished or hidden records are dropped', function () {
    NavigationItem::factory()->linkedTo(Page::factory()->create(['is_published' => false]), NavigationLinkType::Page)->create();
    NavigationItem::factory()->linkedTo(Service::factory()->unpublished()->create(), NavigationLinkType::Service)->create();
    NavigationItem::factory()->linkedTo(Area::factory()->create(['show_page' => false]), NavigationLinkType::Area)->create();

    expect(buildNavigation()->header)->toBe([]);
});

test('linked records supply the label unless one is set', function () {
    $page = Page::factory()->create(['title' => 'About Us', 'slug' => 'about-us']);
    $area = Area::factory()->create(['name' => 'Luton', 'slug' => 'luton', 'show_page' => true]);
    NavigationItem::factory()->linkedTo($page, NavigationLinkType::Page)->create(['label' => 'About', 'sort_order' => 0]);
    NavigationItem::factory()->linkedTo($area, NavigationLinkType::Area)->create(['sort_order' => 1]);

    $header = buildNavigation()->header;

    expect([$header[0]->label, $header[0]->href])->toBe(['About', '/about-us'])
        ->and([$header[1]->label, $header[1]->href])->toBe(['Luton', '/areas/luton']);
});

test('demo records are hidden from menus when demo data is off', function () {
    config(['solta.show_demo_data' => false]);
    $service = Service::factory()->demo()->create();
    NavigationItem::factory()->linkedTo($service, NavigationLinkType::Service)->create();

    expect(buildNavigation()->header)->toBe([]);
});

test('only allowed named routes and safe URLs produce links', function (array $state, ?string $expected) {
    $item = NavigationItem::factory()->create($state);

    expect($item->href())->toBe($expected);
})->with([
    'allowed route' => [['route_name' => 'quote.create'], '/quote'],
    'route not on the allow list' => [['route_name' => 'dev.design-system'], null],
    'unknown route' => [['route_name' => 'nope'], null],
    'site path' => [['link_type' => NavigationLinkType::Url, 'url' => '/quote?service=lofts'], '/quote?service=lofts'],
    'https' => [['link_type' => NavigationLinkType::Url, 'url' => 'https://example.com'], 'https://example.com'],
    'javascript' => [['link_type' => NavigationLinkType::Url, 'url' => 'javascript:alert(1)'], null],
    'protocol-relative' => [['link_type' => NavigationLinkType::Url, 'url' => '//evil.example'], null],
]);

test('links to other sites are marked external', function () {
    NavigationItem::factory()->toUrl('https://example.com/reviews')->create(['label' => 'Reviews']);

    expect(buildNavigation()->header[0]->isExternal)->toBeTrue();
});

test('the services menu groups published menu services by published category', function () {
    $lofts = ServiceCategory::factory()->create(['name' => 'Extensions', 'sort_order' => 1]);
    $kitchens = ServiceCategory::factory()->create(['name' => 'Renovation', 'sort_order' => 0]);
    $hidden = ServiceCategory::factory()->create(['is_published' => false]);
    $empty = ServiceCategory::factory()->create();

    Service::factory()->for($lofts, 'category')->create(['name' => 'Loft Conversions', 'slug' => 'loft-conversions', 'menu_label' => 'Lofts']);
    Service::factory()->for($lofts, 'category')->create(['show_in_menu' => false]);
    Service::factory()->for($kitchens, 'category')->create(['name' => 'Kitchens', 'slug' => 'kitchens']);
    Service::factory()->for($kitchens, 'category')->unpublished()->create();
    Service::factory()->for($hidden, 'category')->create();

    NavigationItem::factory()->create(['label' => 'Services', 'route_name' => 'services.index', 'shows_services_menu' => true]);

    $groups = buildNavigation()->header[0]->serviceGroups;

    expect(array_map(fn ($group) => [$group->label, array_map(fn ($link) => [$link->label, $link->href], $group->links)], $groups))->toBe([
        ['Renovation', [['Kitchens', '/services/kitchens']]],
        ['Extensions', [['Lofts', '/services/loft-conversions']]],
    ]);
    expect($empty->exists)->toBeTrue();
});

test('a parent with nothing to show is dropped', function () {
    $parent = NavigationItem::factory()->heading()->create(['label' => 'More']);
    NavigationItem::factory()->linkedTo(Page::factory()->create(['is_published' => false]), NavigationLinkType::Page)
        ->create(['parent_id' => $parent->id]);

    expect(buildNavigation()->header)->toBe([]);
});

test('footer columns hold their children, and a services column lists every menu service', function () {
    Service::factory()->create(['name' => 'Kitchens', 'slug' => 'kitchens']);
    NavigationItem::factory()->footer()->heading()->create(['label' => 'Services', 'shows_services_menu' => true, 'sort_order' => 0]);
    $legal = NavigationItem::factory()->footer()->heading()->create(['label' => 'Legal', 'sort_order' => 1]);
    NavigationItem::factory()->footer()
        ->linkedTo(Page::factory()->create(['title' => 'Privacy Notice', 'slug' => 'privacy-notice']), NavigationLinkType::Page)
        ->create(['parent_id' => $legal->id]);
    NavigationItem::factory()->footer()->heading()->create(['label' => 'Empty', 'sort_order' => 2]);

    $footer = buildNavigation()->footer;

    expect(array_map(fn ($group) => $group->label, $footer))->toBe(['Services', 'Legal'])
        ->and($footer[0]->links[0]->href)->toBe('/services/kitchens')
        ->and($footer[1]->links[0]->label)->toBe('Privacy Notice');
});

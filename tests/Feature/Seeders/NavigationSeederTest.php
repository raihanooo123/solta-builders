<?php

use App\Enums\NavigationLocation;
use App\Models\NavigationItem;
use Database\Seeders\NavigationSeeder;
use Database\Seeders\PageSeeder;

test('the header and footer menus are seeded once and edits are kept', function () {
    $this->seed([PageSeeder::class, NavigationSeeder::class]);

    $contact = NavigationItem::query()->where('location', NavigationLocation::Header)->where('label', 'Contact')->firstOrFail();
    $contact->update(['label' => 'Get in touch']);
    $count = NavigationItem::query()->count();

    $this->seed(NavigationSeeder::class);

    expect(NavigationItem::query()->count())->toBe($count)
        ->and($contact->fresh()?->label)->toBe('Get in touch')
        ->and(NavigationItem::query()->where('location', NavigationLocation::Header)->where('shows_services_menu', true)->count())->toBe(1)
        ->and(NavigationItem::query()->where('location', NavigationLocation::Footer)->whereNull('parent_id')->pluck('label')->all())
        ->toBe(['Services', 'Company', 'Legal']);
});

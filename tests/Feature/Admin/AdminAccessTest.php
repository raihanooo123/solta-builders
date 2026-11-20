<?php

use App\Models\User;
use Filament\Facades\Filament;
use Filament\Pages\Dashboard;

beforeEach(function () {
    config(['solta.admin_email_domains' => ['soltabuilders.co.uk']]);
});

test('a user flagged as admin can open the panel whatever their email domain', function () {
    $user = User::factory()->admin()->create(['email' => 'owner@gmail.com']);

    expect($user->canAccessPanel(Filament::getPanel('admin')))->toBeTrue();
});

test('a user at the company domain can open the panel', function (string $email) {
    $user = User::factory()->create(['email' => $email]);

    expect($user->canAccessPanel(Filament::getPanel('admin')))->toBeTrue();
})->with(['staff@soltabuilders.co.uk', 'Staff@SoltaBuilders.co.uk']);

test('other and look-alike domains are refused', function (string $email) {
    $user = User::factory()->create(['email' => $email]);

    expect($user->canAccessPanel(Filament::getPanel('admin')))->toBeFalse();
})->with([
    'other domain' => 'someone@example.com',
    'subdomain' => 'someone@mail.soltabuilders.co.uk',
    'prefix look-alike' => 'someone@evilsoltabuilders.co.uk',
    'suffix look-alike' => 'someone@soltabuilders.co.uk.evil.com',
    'domain in the local part' => 'soltabuilders.co.uk@example.com',
]);

test('the allowed domains come from configuration', function () {
    config(['solta.admin_email_domains' => ['example.org']]);

    expect(User::factory()->create(['email' => 'a@example.org'])->canAccessPanel(Filament::getPanel('admin')))->toBeTrue()
        ->and(User::factory()->create(['email' => 'b@soltabuilders.co.uk'])->canAccessPanel(Filament::getPanel('admin')))->toBeFalse();
});

test('is_admin cannot be mass assigned', function () {
    $user = User::factory()->create();
    $user->fill(['is_admin' => true])->save();

    expect($user->fresh()?->is_admin)->toBeFalse();
});

test('the dashboard admits allowed users and refuses others outside local development', function () {
    app()['env'] = 'production';

    $this->actingAs(User::factory()->withTwoFactor()->create(['email' => 'staff@soltabuilders.co.uk']))
        ->get(Dashboard::getUrl(panel: 'admin'))
        ->assertOk();

    $this->actingAs(User::factory()->create(['email' => 'someone@example.com']))
        ->get(Dashboard::getUrl(panel: 'admin'))
        ->assertForbidden();
});

test('two-factor sign-in must be set up before anyone can use the admin', function () {
    $this->actingAs(User::factory()->owner()->create())
        ->get(Dashboard::getUrl(panel: 'admin'))
        ->assertRedirect()
        ->assertRedirectContains('multi-factor');
});

test('the create-owner command makes a flagged admin with the owner role', function () {
    $this->artisan('solta:create-owner')
        ->expectsQuestion('Name', 'Ray Owner')
        ->expectsQuestion('Email address', 'ray@soltabuilders.co.uk')
        ->expectsQuestion('Password (at least 12 characters)', 'a-long-password-123')
        ->assertSuccessful();

    $user = User::query()->where('email', 'ray@soltabuilders.co.uk')->sole();
    expect($user->is_admin)->toBeTrue()->and($user->isOwner())->toBeTrue()->and($user->hasTwoFactorEnabled())->toBeFalse();
});

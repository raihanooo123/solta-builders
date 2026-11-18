<?php

use App\Models\User;
use Filament\Auth\Pages\Login;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
});

test('the admin login page renders', function () {
    $this->get('/admin/login')->assertOk();
});

test('an admin signs in with valid credentials', function () {
    $user = User::factory()->admin()->create();

    Livewire::test(Login::class)
        ->fillForm(['email' => $user->email, 'password' => 'password'])
        ->call('authenticate')
        ->assertHasNoFormErrors();

    $this->assertAuthenticatedAs($user);
});

test('a wrong password is rejected', function () {
    $user = User::factory()->admin()->create();

    Livewire::test(Login::class)
        ->fillForm(['email' => $user->email, 'password' => 'not-the-password'])
        ->call('authenticate')
        ->assertHasFormErrors(['email']);

    $this->assertGuest();
});

test('the public site exposes no account routes', function (string $uri) {
    $this->get($uri)->assertNotFound();
})->with(['/login', '/register', '/forgot-password', '/two-factor-challenge', '/passkeys/login', '/user/passkeys', '/dashboard', '/settings/profile']);

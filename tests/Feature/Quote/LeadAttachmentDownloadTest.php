<?php

use App\Models\Brand;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    Storage::fake('local');
    config(['solta.admin_email_domains' => ['soltabuilders.co.uk']]);
    $this->media = Lead::factory()->create()->addMedia(fakeUpload('plan.pdf', 'pdf'))
        ->withCustomProperties(['original_name' => 'Plan of house.pdf'])->toMediaCollection('attachments');
    $this->url = URL::temporarySignedRoute('admin.lead-attachments.show', now()->addDays(7), ['media' => $this->media->id]);
});

test('a signed link downloads the file for a signed-in admin, under its original name', function () {
    $owner = User::factory()->owner()->withTwoFactor()->create();

    $this->actingAs($owner)
        ->get($this->url)
        ->assertOk()
        ->assertDownload('Plan of house.pdf')
        ->assertHeader('Cache-Control', 'no-store, private');

    // Each download is recorded (who, which lead), without personal data.
    expect(Activity::query()->where('description', 'downloaded attachment')->where('causer_id', $owner->id)->count())->toBe(1);
});

test('editors and owners without two-factor sign-in are refused', function () {
    $this->actingAs(User::factory()->editor()->withTwoFactor()->create())->get($this->url)->assertForbidden();
    $this->actingAs(User::factory()->owner()->create())->get($this->url)->assertForbidden();
});

test('guests are sent to the admin login first', function () {
    $this->get($this->url)->assertRedirect('/admin/login');
});

test('signed-in users who are not admins are refused', function () {
    $this->actingAs(User::factory()->create(['email' => 'someone@example.com']))->get($this->url)->assertForbidden();
});

test('unsigned, tampered and expired links are refused, even for admins', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get(route('admin.lead-attachments.show', ['media' => $this->media->id]))->assertForbidden();
    $this->actingAs($admin)->get($this->url.'x')->assertForbidden();

    $this->travel(8)->days();
    $this->actingAs($admin)->get($this->url)->assertForbidden();
});

test('only lead attachments can be downloaded this way', function () {
    Storage::fake('public');
    $other = Brand::query()->create()->addMedia(makeTestPng(10, 10, [255, 255, 255], ['x' => 0, 'y' => 0, 'width' => 10, 'height' => 10]))
        ->toMediaCollection(Brand::LOGO_STACKED);

    $this->actingAs(User::factory()->admin()->create())
        ->get(URL::temporarySignedRoute('admin.lead-attachments.show', now()->addDay(), ['media' => $other->id]))
        ->assertNotFound();
});

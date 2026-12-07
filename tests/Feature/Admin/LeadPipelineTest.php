<?php

use App\Enums\LeadKind;
use App\Enums\LeadStatus;
use App\Filament\Resources\Leads\LeadResource;
use App\Filament\Resources\Leads\Pages\EditLead;
use App\Filament\Resources\Leads\Pages\ListLeads;
use App\Models\Lead;
use App\Models\Service;
use App\Models\User;
use App\Settings\SiteSettings;
use App\Support\Admin\LeadCsv;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    $this->owner = User::factory()->owner()->withTwoFactor()->create();
});

test('the leads list opens on New, with a tab per status', function () {
    $new = Lead::factory()->create(['status' => LeadStatus::New]);
    $won = Lead::factory()->create(['status' => LeadStatus::Won]);
    $this->actingAs($this->owner);

    Livewire::test(ListLeads::class)
        ->assertCanSeeTableRecords([$new])
        ->assertCanNotSeeTableRecords([$won])
        ->set('activeTab', 'won')
        ->assertCanSeeTableRecords([$won])
        ->assertCanNotSeeTableRecords([$new]);
});

test('changing the status sets the contacted and closed dates', function () {
    $this->travelTo('2026-11-20 09:00');
    $lead = Lead::factory()->create();
    $this->actingAs($this->owner);

    Livewire::test(ListLeads::class)->callAction(TestAction::make('setStatus')->table($lead), data: ['status' => LeadStatus::Contacted->value]);
    expect($lead->fresh())->contacted_at->not->toBeNull()->closed_at->toBeNull();

    $this->travelTo('2026-11-25 09:00');
    Livewire::test(ListLeads::class)->set('activeTab', 'contacted')->callAction(TestAction::make('setStatus')->table($lead), data: ['status' => LeadStatus::Won->value]);
    expect($lead->fresh()->closed_at?->toDateString())->toBe('2026-11-25')
        ->and($lead->fresh()->contacted_at?->toDateString())->toBe('2026-11-20');

    // Reopened: no longer closed.
    $lead->update(['status' => LeadStatus::Quoted]);
    expect($lead->fresh()->closed_at)->toBeNull();
});

test('mark as spam', function () {
    $lead = Lead::factory()->create();
    $this->actingAs($this->owner);

    Livewire::test(ListLeads::class)->callAction(TestAction::make('markSpam')->table($lead));

    expect($lead->fresh())->status->toBe(LeadStatus::Spam)->closed_at->not->toBeNull()->contacted_at->toBeNull();
});

test('only the pipeline fields are editable, and anonymised leads cannot be edited', function () {
    $lead = Lead::factory()->create(['name' => 'Sam Example']);
    $this->actingAs($this->owner);

    Livewire::test(EditLead::class, ['record' => $lead->getRouteKey()])
        ->fillForm(['status' => LeadStatus::Quoted->value, 'internal_notes' => 'Visit booked for Tuesday.', 'name' => 'Changed'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($lead->fresh())->status->toBe(LeadStatus::Quoted)->internal_notes->toBe('Visit booked for Tuesday.')->name->toBe('Sam Example');

    $lead->forceFill(['anonymised_at' => now()])->save();
    $this->get(LeadResource::getUrl('edit', ['record' => $lead], panel: 'admin'))->assertForbidden();
});

test('owners export the filtered leads as CSV, and the export is logged', function () {
    Lead::factory()->create(['status' => LeadStatus::New, 'name' => '=HYPERLINK("http://evil")']);
    Lead::factory()->create(['status' => LeadStatus::Won]);
    $this->actingAs($this->owner);

    Livewire::test(ListLeads::class)->callAction('export')->assertFileDownloaded();

    $entry = Activity::query()->where('description', 'exported leads')->sole();
    expect($entry->causer_id)->toBe($this->owner->id)
        ->and($entry->properties?->toArray())->toBe(['count' => 1, 'tab' => 'new']);
});

test('CSV cells that a spreadsheet would run as formulas are neutralised', function () {
    $csv = LeadCsv::make(collect([Lead::factory()->create(['name' => '=HYPERLINK("http://evil")', 'phone' => '-1+1'])]));

    expect($csv)->toContain("'=HYPERLINK")->toContain("'-1+1")->and(str_getcsv(explode("\n", $csv)[0]))->toBe(LeadCsv::COLUMNS);
});

test('editors cannot export or see leads at all', function () {
    $this->actingAs(User::factory()->editor()->withTwoFactor()->create());

    expect(auth()->user()->can('export', Lead::class))->toBeFalse()
        ->and(auth()->user()->can('viewAny', Lead::class))->toBeFalse();
});

test('a new quote request notifies owners in the admin, without personal details', function () {
    Mail::fake();
    Storage::fake('local');
    fakeServices();
    app(SiteSettings::class)->fill(['lead_notification_emails' => ['leads@example.org']])->save();
    $editor = User::factory()->editor()->withTwoFactor()->create();
    $service = Service::factory()->create(['name' => 'Loft Conversions']);

    $this->post('/quote', validQuote(['service_id' => $service->id, 'name' => 'Sam Example', 'email' => 'sam@example.org']))->assertRedirect('/quote/thanks');

    $lead = Lead::query()->sole();
    $notification = DatabaseNotification::query()->sole();

    expect($notification->notifiable_id)->toBe($this->owner->id)
        ->and($notification->data['title'])->toBe("New quote request {$lead->reference}")
        ->and($notification->data['body'])->toBe('Loft Conversions · LU1')
        ->and(json_encode($notification->data))->not->toContain('Sam Example')->not->toContain('sam@example.org')
        ->and($editor->notifications()->count())->toBe(0);
});

test('viewing a lead is logged', function () {
    $lead = Lead::factory()->create();
    $this->actingAs($this->owner)->get(LeadResource::getUrl('view', ['record' => $lead], panel: 'admin'))->assertOk();

    expect(Activity::query()->where('description', 'viewed')->where('subject_id', $lead->id)->count())->toBe(1);
});

test('callback requests are marked and can be filtered in the pipeline', function () {
    $quote = Lead::factory()->create();
    $callback = Lead::factory()->create(['kind' => LeadKind::Callback, 'callback_slot' => 'Morning', 'email' => null, 'customer_type' => null]);
    $this->actingAs($this->owner);

    Livewire::test(ListLeads::class)
        ->assertCanSeeTableRecords([$quote, $callback])
        ->assertTableColumnStateSet('kind', LeadKind::Callback, $callback)
        ->filterTable('kind', LeadKind::Callback->value)
        ->assertCanSeeTableRecords([$callback])
        ->assertCanNotSeeTableRecords([$quote]);
});

<?php

use App\Enums\LeadStatus;
use App\Models\Lead;
use App\Models\Service;
use App\Models\User;
use App\Settings\SiteSettings;
use App\Support\Admin\ActivityLog;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    Storage::fake('local');
    $this->travelTo('2026-11-20 10:00');
});

/**
 * A lead in a given status, closed (or last changed) a while ago, with an
 * attachment and an activity log entry about it.
 */
function agedLead(LeadStatus $status, string $ago, array $attributes = []): Lead
{
    $when = now()->sub(DateInterval::createFromDateString($ago));
    $lead = Lead::factory()->create([
        'status' => $status,
        'service_id' => Service::factory()->create()->id,
        'address' => '1 High Street',
        'postcode' => 'LU1 2AB',
        'estimate_low' => 20000,
        'estimate_high' => 30000,
        'ip_address' => '203.0.113.9',
        'user_agent' => 'Test browser',
        'internal_notes' => 'Called back.',
        'utm_source' => 'google',
        ...$attributes,
    ]);

    Lead::query()->whereKey($lead->id)->update([
        'closed_at' => $status->isClosed() ? $when : null,
        'updated_at' => $when,
        'created_at' => $when->copy()->subMonth(),
    ]);

    $lead->addMedia(fakeUpload('plan.pdf', 'pdf'))->toMediaCollection('attachments');
    test()->actingAs(User::factory()->owner()->create());
    ActivityLog::record('viewed', $lead);
    auth()->logout();

    return $lead->fresh();
}

function activityAbout(Lead $lead): int
{
    return Activity::query()->where('subject_type', 'lead')->where('subject_id', $lead->id)->count();
}

test('spam is deleted permanently after 30 days, with its attachments and log entries', function () {
    $old = agedLead(LeadStatus::Spam, '31 days');
    $recent = agedLead(LeadStatus::Spam, '29 days');
    $path = $old->getFirstMedia('attachments')?->getPath();

    $this->artisan('solta:lead-retention')->expectsOutputToContain('Deleted 1 spam leads')->assertSuccessful();

    expect(Lead::withTrashed()->find($old->id))->toBeNull()
        ->and(file_exists((string) $path))->toBeFalse()
        ->and(activityAbout($old))->toBe(0)
        ->and(Lead::find($recent->id))->not->toBeNull();
});

test('lost leads are anonymised after 24 months, keeping what is needed for reporting', function () {
    $old = agedLead(LeadStatus::Lost, '25 months');
    $recent = agedLead(LeadStatus::Lost, '23 months');

    $this->artisan('solta:lead-retention')->expectsOutputToContain('anonymised 1 leads')->assertSuccessful();

    $old->refresh();
    expect($old->only(['name', 'email', 'phone', 'address', 'description', 'ip_address', 'user_agent', 'internal_notes']))
        ->each->toBeNull()
        ->and($old->postcode)->toBe('LU1')
        ->and($old->getMedia('attachments'))->toBeEmpty()
        ->and($old->anonymised_at)->not->toBeNull()
        // Kept for reporting.
        ->and($old->status)->toBe(LeadStatus::Lost)
        ->and($old->service_id)->not->toBeNull()
        ->and((float) $old->estimate_low)->toBe(20000.0)
        ->and($old->closed_at)->not->toBeNull()
        ->and($old->created_at)->not->toBeNull()
        ->and($old->utm_source)->toBe('google')
        ->and(activityAbout($old))->toBe(0);

    expect($recent->fresh()?->name)->not->toBeNull()
        ->and(activityAbout($recent))->toBe(1);
});

test('open leads with no change for 24 months count as closed without a win', function () {
    $stale = agedLead(LeadStatus::Quoted, '25 months');
    $active = agedLead(LeadStatus::Quoted, '2 months');

    $this->artisan('solta:lead-retention')->assertSuccessful();

    expect($stale->fresh()?->anonymised_at)->not->toBeNull()
        ->and($active->fresh()?->anonymised_at)->toBeNull();
});

test('won leads are kept for 6 years, then anonymised', function () {
    $old = agedLead(LeadStatus::Won, '6 years 1 day');
    $recent = agedLead(LeadStatus::Won, '5 years 11 months');

    $this->artisan('solta:lead-retention')->assertSuccessful();

    expect($old->fresh()?->email)->toBeNull()
        ->and($old->fresh()?->status)->toBe(LeadStatus::Won)
        ->and($recent->fresh()?->email)->not->toBeNull();
});

test('the periods come from Site settings', function () {
    app(SiteSettings::class)->fill(['retention_spam_days' => 7, 'retention_lost_months' => 6, 'retention_won_years' => 2])->save();
    $spam = agedLead(LeadStatus::Spam, '8 days');
    $lost = agedLead(LeadStatus::Lost, '7 months');
    $won = agedLead(LeadStatus::Won, '25 months');

    $this->artisan('solta:lead-retention')->assertSuccessful();

    expect(Lead::withTrashed()->find($spam->id))->toBeNull()
        ->and($lost->fresh()?->anonymised_at)->not->toBeNull()
        ->and($won->fresh()?->anonymised_at)->not->toBeNull();
});

test('soft-deleted leads follow the same rules, and anonymised leads are left alone', function () {
    $trashed = agedLead(LeadStatus::Lost, '25 months');
    $trashed->delete();
    $done = agedLead(LeadStatus::Lost, '30 months', ['name' => null, 'email' => null]);
    Lead::query()->whereKey($done->id)->update(['anonymised_at' => now()->subMonths(5)]);

    $this->artisan('solta:lead-retention')->expectsOutputToContain('anonymised 1 leads')->assertSuccessful();

    expect(Lead::withTrashed()->find($trashed->id)?->anonymised_at)->not->toBeNull()
        ->and($done->fresh()?->anonymised_at?->toDateString())->toBe(now()->subMonths(5)->toDateString());
});

test('the run itself is logged, without personal data', function () {
    agedLead(LeadStatus::Spam, '40 days', ['name' => 'Sam Example']);

    $this->artisan('solta:lead-retention')->assertSuccessful();

    $entry = Activity::query()->where('description', 'lead retention')->sole();
    expect($entry->properties?->toArray())->toBe(['deleted' => 1, 'anonymised' => 0])
        ->and(json_encode(Activity::all()))->not->toContain('Sam Example');
});

test('retention runs every day', function () {
    $events = collect(app(Schedule::class)->events())
        ->filter(fn ($event) => str_contains((string) $event->command, 'solta:lead-retention'));

    expect($events)->toHaveCount(1)
        ->and($events->first()->expression)->toBe('15 3 * * *');
});

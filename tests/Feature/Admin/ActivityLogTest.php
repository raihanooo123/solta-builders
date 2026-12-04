<?php

use App\Enums\LeadStatus;
use App\Models\Lead;
use App\Models\Service;
use App\Models\User;
use Spatie\Activitylog\Models\Activity;

test('admin changes record who, what, which fields and when, never the values', function () {
    $service = Service::factory()->create(['name' => 'Lofts']);
    $editor = User::factory()->editor()->create();
    $this->actingAs($editor);
    $this->travelTo('2026-11-20 14:30');

    $service->update(['name' => 'Loft conversions', 'summary' => 'New summary text']);

    $entry = Activity::query()->where('subject_type', 'service')->where('event', 'updated')->sole();
    expect($entry->causer_id)->toBe($editor->id)
        ->and($entry->subject_id)->toBe($service->id)
        ->and($entry->properties?->toArray())->toBe(['fields' => ['name', 'summary']])
        ->and($entry->created_at?->toDateTimeString())->toBe('2026-11-20 14:30:00')
        ->and(json_encode($entry->toArray()))->not->toContain('Loft conversions')->not->toContain('New summary text');
});

test('personal fields on leads are logged by name only', function () {
    $lead = Lead::factory()->create(['name' => 'Sam Example']);
    $this->actingAs(User::factory()->owner()->create());

    $lead->update(['internal_notes' => 'Prefers mornings', 'status' => LeadStatus::Contacted]);

    $entry = Activity::query()->where('subject_type', 'lead')->sole();
    expect($entry->properties?->toArray()['fields'])->toContain('internal_notes', 'status', 'contacted_at')
        ->and(json_encode(Activity::all()))->not->toContain('Prefers mornings')->not->toContain('Sam Example');
});

test('changes without a signed-in admin (seeders, the public site) are not logged', function () {
    Service::factory()->create();
    Lead::factory()->create();

    expect(Activity::query()->count())->toBe(0);
});

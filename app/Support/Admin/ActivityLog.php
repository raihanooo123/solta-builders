<?php

namespace App\Support\Admin;

use App\Models\Lead;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Spatie\Activitylog\Models\Activity;

/**
 * The admin activity log: who did what to which record, and when. Only field
 * names are recorded, never values, so no personal data is copied into the
 * log. Entries about a lead are deleted when the lead is anonymised or
 * deleted (see LeadRetention).
 */
final class ActivityLog
{
    /** Columns never worth logging as "changed". */
    private const array IGNORED = ['updated_at', 'created_at', 'draft_snapshot', 'is_draft'];

    /**
     * @param  array<string, mixed>  $properties  identifiers only (never personal data)
     */
    public static function record(string $description, ?Model $subject = null, array $properties = []): void
    {
        $logger = activity('admin')->causedBy(Auth::user())->withProperties($properties);

        if ($subject !== null) {
            $logger->performedOn($subject);
        }

        $logger->event($description)->log($description);
    }

    /**
     * Log a model event made by a signed-in user (seeders, jobs and the public
     * site are not logged here).
     */
    public static function modelEvent(Model $model, string $event): void
    {
        if (Auth::user() === null) {
            return;
        }

        $fields = $event === 'updated'
            ? array_values(array_diff(array_keys($model->getChanges()), self::IGNORED))
            : [];

        if ($event === 'updated' && $fields === []) {
            return;
        }

        self::record($event, $model, $fields === [] ? [] : ['fields' => $fields]);
    }

    /**
     * Remove every entry about a lead (anonymised or deleted under the
     * retention rules).
     */
    public static function forgetLead(Lead $lead): void
    {
        Activity::query()
            ->where('subject_type', $lead->getMorphClass())
            ->where('subject_id', $lead->getKey())
            ->delete();
    }
}

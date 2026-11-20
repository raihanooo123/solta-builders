<?php

namespace App\Models\Concerns;

use App\Support\Admin\ActivityLog;
use Illuminate\Database\Eloquent\Model;

/**
 * Records admin changes (created, changed field names, deleted) in the
 * activity log. Values are never stored.
 */
trait RecordsAdminActivity
{
    public static function bootRecordsAdminActivity(): void
    {
        static::created(fn (Model $model) => ActivityLog::modelEvent($model, 'created'));
        static::updated(fn (Model $model) => ActivityLog::modelEvent($model, 'updated'));
        static::deleted(fn (Model $model) => ActivityLog::modelEvent($model, 'deleted'));
    }
}

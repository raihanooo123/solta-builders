<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Opening hours move from free text ({days, hours}) to structured entries:
 * {day, closed, periods: [{opens, closes}]}. Free text can't be converted
 * reliably, so those entries are dropped (none existed when this shipped);
 * entries already in the new shape are kept.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->update('company.opening_hours', fn (mixed $hours): array => array_values(array_filter(
            is_array($hours) ? $hours : [],
            fn (mixed $entry): bool => is_array($entry) && isset($entry['day']),
        )));
    }
};

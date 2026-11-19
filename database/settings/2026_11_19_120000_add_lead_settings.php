<?php

use App\Settings\DraftSettings;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        // Who receives new-lead emails (the launch check requires at least one).
        $this->migrator->add('site.lead_notification_emails', []);

        // DRAFT wording, tracked by the launch check until replaced.
        foreach (DraftSettings::SITE as $property => $draft) {
            $this->migrator->add("site.{$property}", $draft);
        }
    }
};

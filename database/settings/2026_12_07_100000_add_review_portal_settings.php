<?php

use App\Settings\DraftSettings;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    /**
     * Review portal: how long an invite link works, and DRAFT wording
     * tracked by the launch check until replaced.
     */
    public function up(): void
    {
        $this->migrator->add('site.review_invite_days', 30);

        foreach (DraftSettings::REVIEWS as $property => $draft) {
            $this->migrator->add("site.{$property}", $draft);
        }
    }
};

<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    /**
     * Lead retention periods (state them in the privacy notice).
     */
    public function up(): void
    {
        $this->migrator->add('site.retention_spam_days', 30);
        $this->migrator->add('site.retention_lost_months', 24);
        $this->migrator->add('site.retention_won_years', 6);
    }
};

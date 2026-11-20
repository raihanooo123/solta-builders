<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        // Cookieless analytics (Plausible or Fathom): off while either is empty.
        $this->migrator->rename('site.analytics_id', 'site.analytics_site_id');
        $this->migrator->add('site.analytics_provider', null);

        // Cross-page UTM attribution: a consent category, off until switched on.
        $this->migrator->add('site.attribution_consent_enabled', false);
    }
};

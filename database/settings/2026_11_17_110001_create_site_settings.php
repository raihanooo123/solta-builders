<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('site.portfolio_min_projects', 3);
        $this->migrator->add('site.estimator_enabled', false);
        $this->migrator->add('site.cta_label', 'Get a Free Quote');
        $this->migrator->add('site.coverage_radius_miles', 40);
        $this->migrator->add('site.analytics_id', null);
    }
};

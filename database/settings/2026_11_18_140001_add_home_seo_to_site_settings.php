<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('site.home_title', null);
        $this->migrator->add('site.home_description', null);
    }
};

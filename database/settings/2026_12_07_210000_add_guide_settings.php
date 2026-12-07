<?php

use App\Settings\DraftSettings;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    /**
     * The planning-guide disclaimer (DRAFT, tracked by the launch check).
     */
    public function up(): void
    {
        foreach (DraftSettings::GUIDES as $property => $draft) {
            $this->migrator->add("site.{$property}", $draft);
        }
    }
};

<?php

use App\Settings\DraftSettings;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('company.vat_registered', false);

        // DRAFT wording, tracked by the launch check while the estimator is on.
        foreach (DraftSettings::ESTIMATOR as $property => $draft) {
            $this->migrator->add("site.{$property}", $draft);
        }
    }
};

<?php

use App\Settings\DraftSettings;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    /**
     * Pre-filled WhatsApp messages, callback time slots, the "Email me this
     * estimate" wording (all DRAFT, tracked by the launch check) and dates
     * the office is closed.
     */
    public function up(): void
    {
        foreach ([...DraftSettings::ENQUIRIES, ...DraftSettings::ESTIMATE_EMAIL] as $property => $draft) {
            $this->migrator->add("site.{$property}", $draft);
        }

        $this->migrator->add('company.closures', []);
    }
};

<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('company.legal_name', 'Solta Builders Limited');
        $this->migrator->add('company.trading_name', 'Solta Builders');
        $this->migrator->add('company.company_number', '17549131');
        $this->migrator->add('company.place_of_registration', 'England and Wales');
        $this->migrator->add('company.registered_office', null);
        $this->migrator->add('company.vat_number', null);
        $this->migrator->add('company.phone', null);
        $this->migrator->add('company.whatsapp', null);
        $this->migrator->add('company.email', null);
        $this->migrator->add('company.base_town', 'Luton');
        $this->migrator->add('company.base_postcode', null);
        $this->migrator->add('company.service_area_label', 'London & the Home Counties');
        $this->migrator->add('company.opening_hours', []);
        $this->migrator->add('company.socials', []);
    }
};

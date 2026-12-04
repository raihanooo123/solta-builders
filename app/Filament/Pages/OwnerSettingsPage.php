<?php

namespace App\Filament\Pages;

use App\Models\User;
use App\Support\Admin\ActivityLog;
use Filament\Pages\SettingsPage;

/**
 * Settings pages: owners only (editors get 403), and every save is logged.
 */
abstract class OwnerSettingsPage extends SettingsPage
{
    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->isOwner();
    }

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.settings');
    }

    protected function afterSave(): void
    {
        ActivityLog::record('settings saved', properties: ['settings' => class_basename(static::getSettings())]);
    }
}

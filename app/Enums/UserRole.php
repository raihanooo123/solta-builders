<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Admin roles. Owners can do everything. Editors manage content (services,
 * areas, pages, sections, projects, testimonials, media including
 * inspiration images, menus) but not leads, settings, exports or users.
 */
enum UserRole: string implements HasLabel
{
    case Owner = 'owner';
    case Editor = 'editor';

    public function getLabel(): string
    {
        return match ($this) {
            self::Owner => 'Owner',
            self::Editor => 'Editor',
        };
    }
}

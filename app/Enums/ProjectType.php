<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Provenance of a project. Anything other than Completed must be labelled
 * clearly on the public site so no work is presented as Solta's own when it isn't.
 */
enum ProjectType: string implements HasColor, HasLabel
{
    /** Delivered by Solta Builders Limited. */
    case Completed = 'completed';

    /** Delivered by the team before the company was incorporated. */
    case PriorTeam = 'prior_team';

    /** Illustrates a type of project we deliver; not a specific completed job. */
    case Example = 'example';

    public function getLabel(): string
    {
        return match ($this) {
            self::Completed => 'Completed by Solta',
            self::PriorTeam => 'Prior team work',
            self::Example => 'Example project type',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Completed => 'success',
            self::PriorTeam => 'warning',
            self::Example => 'gray',
        };
    }

    /**
     * Badge text shown on the public site, or null when no label is needed.
     */
    public function publicBadge(): ?string
    {
        return match ($this) {
            self::Completed => null,
            self::PriorTeam => 'Our team’s earlier work',
            self::Example => 'Example',
        };
    }

    /**
     * Disclosure shown alongside non-completed projects on the public site.
     */
    public function publicDisclosure(): ?string
    {
        return match ($this) {
            self::Completed => null,
            self::PriorTeam => 'Carried out by members of our team before Solta Builders Limited was incorporated.',
            self::Example => 'An example of the type of project we deliver, not a specific completed Solta Builders job.',
        };
    }

    public function requiresDisclosure(): bool
    {
        return $this !== self::Completed;
    }
}

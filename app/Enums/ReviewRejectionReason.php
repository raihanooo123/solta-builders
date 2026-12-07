<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * The only grounds for not publishing (or withdrawing) a review. They are
 * objective on purpose: a low rating or criticism is never one of them.
 */
enum ReviewRejectionReason: string implements HasLabel
{
    case Abusive = 'abusive';
    case PersonalData = 'personal_data';
    case NotAboutOurWork = 'not_about_our_work';
    case NotGenuine = 'not_genuine';
    case CustomerRequest = 'customer_request';

    public function getLabel(): string
    {
        return match ($this) {
            self::Abusive => 'Abusive, offensive or discriminatory',
            self::PersonalData => 'Contains someone’s personal details',
            self::NotAboutOurWork => 'Not about our work',
            self::NotGenuine => 'Not a genuine customer review',
            self::CustomerRequest => 'The customer asked us to remove it',
        };
    }
}

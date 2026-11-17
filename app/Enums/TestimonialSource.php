<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum TestimonialSource: string implements HasLabel
{
    case Google = 'google';
    case Checkatrade = 'checkatrade';
    case Trustpilot = 'trustpilot';
    case MyBuilder = 'mybuilder';
    case Houzz = 'houzz';
    case Facebook = 'facebook';
    case Direct = 'direct';

    public function getLabel(): string
    {
        return match ($this) {
            self::Google => 'Google',
            self::Checkatrade => 'Checkatrade',
            self::Trustpilot => 'Trustpilot',
            self::MyBuilder => 'MyBuilder',
            self::Houzz => 'Houzz',
            self::Facebook => 'Facebook',
            self::Direct => 'Direct from customer',
        };
    }
}

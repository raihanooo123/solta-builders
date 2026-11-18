<?php

namespace App\Support;

/**
 * Turns a phone number as typed in settings ("01632 960123", "+44 1632 960123")
 * into link targets. UK numbers starting with 0 are assumed.
 */
final class PhoneNumber
{
    /**
     * E.164 form (+441632960123), or null if the number can't be read.
     */
    public static function toE164(string $number): ?string
    {
        $compact = (string) preg_replace('/[^\d+]/', '', $number);
        $digits = (string) preg_replace('/\D/', '', $compact);

        $international = match (true) {
            str_starts_with($compact, '+') => $digits,
            str_starts_with($compact, '00') => substr($digits, 2),
            str_starts_with($compact, '0') => '44'.substr($digits, 1),
            default => null,
        };

        if ($international === null || preg_match('/^[1-9]\d{7,14}$/', $international) !== 1) {
            return null;
        }

        return '+'.$international;
    }

    public static function telHref(string $number): ?string
    {
        $e164 = self::toE164($number);

        return $e164 === null ? null : 'tel:'.$e164;
    }

    public static function whatsAppHref(string $number): ?string
    {
        $e164 = self::toE164($number);

        return $e164 === null ? null : 'https://wa.me/'.ltrim($e164, '+');
    }
}

<?php

namespace App\Support\Estimator;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;

/**
 * Carries an estimate into the quote form without trusting the browser: the
 * figures and choices are encrypted, so the lead records exactly the range
 * that was shown. Tokens older than MAX_AGE_DAYS are ignored.
 */
final class EstimateToken
{
    public const int MAX_AGE_DAYS = 30;

    public static function issue(Estimate $estimate): string
    {
        return Crypt::encrypt([
            'low' => $estimate->low,
            'high' => $estimate->high,
            'inputs' => $estimate->inputs,
            'vat_registered' => $estimate->vatRegistered,
            'at' => now()->getTimestamp(),
        ]);
    }

    /**
     * @return array{low: int, high: int, inputs: array<string, mixed>, vat_registered: bool, at: int}|null
     */
    public static function read(?string $token): ?array
    {
        if (blank($token)) {
            return null;
        }

        try {
            $data = Crypt::decrypt((string) $token);
        } catch (DecryptException) {
            return null;
        }

        if (! is_array($data) || ! isset($data['low'], $data['high'], $data['inputs'], $data['at'])
            || now()->getTimestamp() - (int) $data['at'] > self::MAX_AGE_DAYS * 86400) {
            return null;
        }

        /** @var array{low: int, high: int, inputs: array<string, mixed>, vat_registered: bool, at: int} $data */
        return $data;
    }
}

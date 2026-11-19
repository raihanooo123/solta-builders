<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Crypt;

/**
 * The form's encrypted start time must be real and at least $seconds old:
 * people take longer than that; simple bots don't.
 */
class MinimumFillTime implements ValidationRule
{
    public function __construct(private int $seconds = 3) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        try {
            $started = is_string($value) ? (int) Crypt::decryptString($value) : 0;
        } catch (DecryptException) {
            $started = 0;
        }

        if ($started === 0 || now()->getTimestamp() - $started < $this->seconds) {
            $fail('site.validation.too_fast')->translate();
        }
    }
}

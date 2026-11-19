<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Verifies a Cloudflare Turnstile token with Cloudflare (server-side).
 */
class Turnstile implements ValidationRule
{
    public function __construct(private ?string $ip = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! config('services.turnstile.enabled')) {
            return;
        }

        if (! is_string($value) || $value === '') {
            $fail('site.validation.turnstile')->translate();

            return;
        }

        try {
            $passed = (bool) Http::asForm()->timeout(5)->post((string) config('services.turnstile.verify_url'), [
                'secret' => config('services.turnstile.secret_key'),
                'response' => $value,
                'remoteip' => $this->ip,
            ])->json('success', false);
        } catch (Throwable) {
            $passed = false;
        }

        if (! $passed) {
            $fail('site.validation.turnstile')->translate();
        }
    }
}
